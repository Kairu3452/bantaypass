<?php

namespace App\Models;

use App\Services\PassSigner;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ed25519-signed, single-use visitor pass issued with every sale.
 */
class Pass extends Model
{
    public const ACTIVE = 'active';

    public const CHECKED_IN = 'checked_in';

    public const CHECKED_OUT = 'checked_out';

    public const REVOKED = 'revoked';

    protected $fillable = [
        'sale_id', 'pass_code', 'admits', 'valid_from', 'valid_until', 'signature', 'status',
        'checked_in_at', 'checked_in_by', 'verification_method',
        'checked_out_at', 'checked_out_by', 'revoked_at', 'revoked_by', 'revoke_reason',
    ];

    protected function casts(): array
    {
        return [
            'admits' => 'integer',
            'valid_from' => 'datetime',
            'valid_until' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isExpired(): bool
    {
        return now()->greaterThan($this->valid_until);
    }

    /**
     * Status shown to people: an unused pass past its window reads "expired".
     */
    public function displayStatus(): string
    {
        if ($this->status === self::ACTIVE && $this->isExpired()) {
            return 'expired';
        }

        return $this->status;
    }

    /**
     * The QR payload: BP1.<claims>.<signature>
     */
    public function token(): string
    {
        return app(PassSigner::class)->tokenFor($this);
    }
}
