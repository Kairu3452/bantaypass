<?php

use App\Services\AuditLogger;
use App\Services\KeyStore;
use Illuminate\Support\Facades\Artisan;

Artisan::command('bantaypass:keys {--force : Replace existing keys (old passes stop verifying)}', function (KeyStore $keys) {
    foreach ([KeyStore::PASS_SIGNING, KeyStore::LOG_CHECKPOINT] as $name) {
        if ($this->option('force')) {
            $keys->rotate($name);
        }
        $this->info(sprintf('%-15s fingerprint %s', $name, $keys->fingerprint($name)));
    }
})->purpose('Create (or rotate) the Ed25519 keys for passes and log checkpoints');

Artisan::command('bantaypass:verify-log', function (AuditLogger $audit) {
    $result = $audit->verify();

    if ($result['ok']) {
        $this->info("Audit chain intact. {$result['checked']} entries checked. Head: {$result['head']}");

        return 0;
    }

    $this->error("Audit chain BROKEN at entry #{$result['broken_id']}: {$result['reason']}");

    return 1;
})->purpose('Check the hash-chained audit log for tampering');
