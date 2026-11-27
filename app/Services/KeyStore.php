<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Holds the Ed25519 key pairs used by BantayPass.
 * Separate keys for separate jobs (pass signing vs. log checkpoints).
 * Keys live in storage/app/private/keys, outside the public web root,
 * and are created on first use.
 */
class KeyStore
{
    public const PASS_SIGNING = 'pass-signing';

    public const LOG_CHECKPOINT = 'log-checkpoint';

    /** @var array<string, string> */
    private array $cache = [];

    public function secretKey(string $name): string
    {
        return sodium_crypto_sign_secretkey($this->keypair($name));
    }

    public function publicKey(string $name): string
    {
        return sodium_crypto_sign_publickey($this->keypair($name));
    }

    public function fingerprint(string $name): string
    {
        return substr(hash('sha256', $this->publicKey($name)), 0, 16);
    }

    public function rotate(string $name): void
    {
        $path = $this->path($name);
        if (File::exists($path)) {
            File::delete($path);
        }
        unset($this->cache[$name]);
        $this->keypair($name);
    }

    private function keypair(string $name): string
    {
        if (isset($this->cache[$name])) {
            return $this->cache[$name];
        }

        $path = $this->path($name);

        if (! File::exists($path)) {
            File::ensureDirectoryExists(dirname($path), 0700);
            File::put($path, base64_encode(sodium_crypto_sign_keypair()));
            @chmod($path, 0600);
        }

        $keypair = base64_decode(trim(File::get($path)), true);

        if ($keypair === false || strlen($keypair) !== SODIUM_CRYPTO_SIGN_KEYPAIRBYTES) {
            throw new RuntimeException("The {$name} key file is damaged. Rotate it with: php artisan bantaypass:keys --force");
        }

        return $this->cache[$name] = $keypair;
    }

    private function path(string $name): string
    {
        return dirname(config('bantaypass.signing_key_path'))."/{$name}.key";
    }
}
