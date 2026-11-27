<?php

namespace App\Services;

use App\Models\Pass;
use App\Models\Product;
use App\Models\Sale;

/**
 * Issues and checks Ed25519-signed visitor passes (RFC 8032).
 *
 * Token format (what the QR code holds):
 *   BP1.<base64url(claims JSON)>.<base64url(64-byte signature)>
 *
 * Claims: version, random pass ID, property ID, people admitted, validity
 * window. No visitor name and no unit, so a leaked screenshot reveals nothing.
 */
class PassSigner
{
    public const PREFIX = 'BP1';

    public function __construct(private KeyStore $keys) {}

    public function issue(Sale $sale, Product $product): Pass
    {
        $validFrom = now()->startOfMinute();

        $pass = new Pass([
            'sale_id' => $sale->id,
            'pass_code' => bin2hex(random_bytes(16)),
            'admits' => $sale->quantity,
            'valid_from' => $validFrom,
            'valid_until' => $validFrom->copy()->addHours($product->validity_hours),
            'status' => Pass::ACTIVE,
        ]);

        $pass->signature = $this->b64url(
            sodium_crypto_sign_detached($this->claimsJson($pass), $this->keys->secretKey(KeyStore::PASS_SIGNING))
        );
        $pass->save();

        return $pass;
    }

    public function tokenFor(Pass $pass): string
    {
        return self::PREFIX.'.'.$this->b64url($this->claimsJson($pass)).'.'.$pass->signature;
    }

    /**
     * Splits a token and checks its signature before any field is trusted.
     *
     * @return array{status: string, claims?: array<string, mixed>}
     */
    public function open(string $token): array
    {
        $parts = explode('.', trim($token));

        if (count($parts) !== 3 || $parts[0] !== self::PREFIX) {
            return ['status' => 'malformed'];
        }

        $json = $this->unb64url($parts[1]);
        $signature = $this->unb64url($parts[2]);

        if ($json === null || $signature === null || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return ['status' => 'malformed'];
        }

        if (! sodium_crypto_sign_verify_detached($signature, $json, $this->keys->publicKey(KeyStore::PASS_SIGNING))) {
            return ['status' => 'bad_signature'];
        }

        $claims = json_decode($json, true);

        if (! is_array($claims) || ! isset($claims['pid'], $claims['prop'], $claims['n'], $claims['nbf'], $claims['exp'])) {
            return ['status' => 'malformed'];
        }

        return ['status' => 'ok', 'claims' => $claims];
    }

    public function claimsJson(Pass $pass): string
    {
        return json_encode([
            'v' => 1,
            'pid' => $pass->pass_code,
            'prop' => config('bantaypass.property_id'),
            'n' => $pass->admits,
            'nbf' => $pass->valid_from->getTimestamp(),
            'exp' => $pass->valid_until->getTimestamp(),
        ], JSON_UNESCAPED_SLASHES);
    }

    private function b64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private function unb64url(string $text): ?string
    {
        if ($text === '' || ! preg_match('/^[A-Za-z0-9_-]+$/', $text)) {
            return null;
        }

        $decoded = base64_decode(strtr($text, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
