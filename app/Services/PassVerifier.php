<?php

namespace App\Services;

use App\Models\Pass;

/**
 * Checkpoint verification (BantayPass M3): signature first, then property,
 * record match, revocation, single use, and time window.
 */
class PassVerifier
{
    public function __construct(private PassSigner $signer) {}

    public function check(string $token): PassCheckResult
    {
        $opened = $this->signer->open($token);

        if ($opened['status'] !== 'ok') {
            return PassCheckResult::make($opened['status']);
        }

        $claims = $opened['claims'];

        if ($claims['prop'] !== config('bantaypass.property_id')) {
            return PassCheckResult::make('wrong_property');
        }

        $pass = Pass::with(['sale.product', 'sale.customer.faceTemplate', 'sale.seller'])
            ->where('pass_code', (string) $claims['pid'])
            ->first();

        if (! $pass) {
            return PassCheckResult::make('unknown');
        }

        if ((int) $claims['n'] !== $pass->admits
            || (int) $claims['nbf'] !== $pass->valid_from->getTimestamp()
            || (int) $claims['exp'] !== $pass->valid_until->getTimestamp()) {
            return PassCheckResult::make('mismatch', $pass);
        }

        return match (true) {
            $pass->status === Pass::REVOKED => PassCheckResult::make('revoked', $pass),
            $pass->status !== Pass::ACTIVE => PassCheckResult::make('already_used', $pass),
            now()->getTimestamp() < (int) $claims['nbf'] => PassCheckResult::make('not_yet_valid', $pass),
            now()->getTimestamp() > (int) $claims['exp'] => PassCheckResult::make('expired', $pass),
            default => PassCheckResult::make('ok', $pass),
        };
    }
}
