<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Tamper-evident activity log (Accounting in AAA).
 *
 * hash = HMAC-SHA256(key, prev_hash | created_at | user | action | subject | details | ip)
 *
 * Any edit, deletion, insertion or reordering of a row breaks the chain at
 * that row, and verify() reports where. A signed checkpoint of the latest
 * hash can be downloaded and kept off the server.
 */
class AuditLogger
{
    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    public function __construct(private KeyStore $keys) {}

    /**
     * @param  array<string, mixed>  $details
     */
    public function record(string $action, ?Model $subject = null, array $details = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();

        return DB::transaction(function () use ($action, $subject, $details, $actor) {
            $prev = DB::table('audit_logs')->orderByDesc('id')->lockForUpdate()->value('hash') ?? self::GENESIS;

            $row = [
                'user_id' => $actor?->getKey(),
                'actor' => $actor?->username ?? 'system',
                'action' => $action,
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id' => $subject?->getKey(),
                'details' => $details ? json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => app()->runningInConsole() ? null : request()->ip(),
                'created_at' => now()->format('Y-m-d H:i:s'),
                'prev_hash' => $prev,
            ];
            $row['hash'] = $this->hashFor($row);

            $id = DB::table('audit_logs')->insertGetId($row);

            return AuditLog::findOrFail($id);
        });
    }

    /**
     * Walks the whole chain from the first row.
     *
     * @return array{ok: bool, checked: int, broken_id: int|null, reason: string|null, head: string}
     */
    public function verify(): array
    {
        $expectedPrev = self::GENESIS;
        $checked = 0;

        foreach (DB::table('audit_logs')->orderBy('id')->lazyById(500) as $row) {
            $row = (array) $row;

            if ($row['prev_hash'] !== $expectedPrev) {
                return $this->result(false, $checked, (int) $row['id'], 'A row before this one was deleted, inserted, or moved.', $expectedPrev);
            }

            if (! hash_equals($this->hashFor($row), (string) $row['hash'])) {
                return $this->result(false, $checked, (int) $row['id'], 'This row was edited after it was written.', $expectedPrev);
            }

            $expectedPrev = $row['hash'];
            $checked++;
        }

        return $this->result(true, $checked, null, null, $expectedPrev);
    }

    /**
     * A signed statement of the current chain head, meant to be stored off
     * the server (USB / separate device) by the property manager and DPO.
     *
     * @return array<string, mixed>
     */
    public function checkpoint(): array
    {
        $head = DB::table('audit_logs')->orderByDesc('id')->first(['id', 'hash']);

        $statement = [
            'property' => config('bantaypass.property_id'),
            'last_entry_id' => $head?->id ?? 0,
            'head_hash' => $head?->hash ?? self::GENESIS,
            'signed_at' => now()->toIso8601String(),
            'key_fingerprint' => $this->keys->fingerprint(KeyStore::LOG_CHECKPOINT),
        ];
        $json = json_encode($statement, JSON_UNESCAPED_SLASHES);

        return $statement + [
            'public_key' => base64_encode($this->keys->publicKey(KeyStore::LOG_CHECKPOINT)),
            'signature' => base64_encode(sodium_crypto_sign_detached($json, $this->keys->secretKey(KeyStore::LOG_CHECKPOINT))),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function hashFor(array $row): string
    {
        $canonical = implode("\n", [
            $row['prev_hash'],
            (string) $row['created_at'],
            (string) ($row['user_id'] ?? ''),
            (string) $row['actor'],
            (string) $row['action'],
            (string) ($row['subject_type'] ?? ''),
            (string) ($row['subject_id'] ?? ''),
            (string) ($row['details'] ?? ''),
            (string) ($row['ip_address'] ?? ''),
        ]);

        return hash_hmac('sha256', $canonical, 'bantaypass-audit|'.config('app.key'));
    }

    private function result(bool $ok, int $checked, ?int $brokenId, ?string $reason, string $head): array
    {
        return ['ok' => $ok, 'checked' => $checked, 'broken_id' => $brokenId, 'reason' => $reason, 'head' => $head];
    }
}
