<?php

namespace App\Services;

use App\Models\Pass;

/**
 * Outcome of checking a pass at the checkpoint.
 */
final class PassCheckResult
{
    public const MESSAGES = [
        'ok' => 'Valid pass. Sight the visitor\'s ID (do not keep it), or run the face check if the visitor opted in, then check in.',
        'malformed' => 'Not a BantayPass code. The QR code or text is damaged or from another system.',
        'bad_signature' => 'Forged or altered pass: the digital signature does not match. Do not admit on this pass.',
        'wrong_property' => 'This pass was issued for a different property.',
        'unknown' => 'Signed pass not found in this desk\'s records. Call the supervisor.',
        'mismatch' => 'Pass details do not match the issued record. Treat as altered.',
        'revoked' => 'This pass was revoked.',
        'already_used' => 'Already used: this single-use pass was checked in before (possible shared screenshot).',
        'not_yet_valid' => 'Pass is not valid yet.',
        'expired' => 'Pass expired. Ask the visitor to get a new pass.',
    ];

    private function __construct(
        public readonly string $code,
        public readonly ?Pass $pass = null,
    ) {}

    public static function make(string $code, ?Pass $pass = null): self
    {
        return new self($code, $pass);
    }

    public function ok(): bool
    {
        return $this->code === 'ok';
    }

    public function message(): string
    {
        return self::MESSAGES[$this->code] ?? 'Pass rejected.';
    }
}
