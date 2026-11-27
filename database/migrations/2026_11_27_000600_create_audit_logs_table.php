<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BantayPass Accounting: tamper-evident, hash-chained activity log.
 * Each row stores an HMAC-SHA256 over its own content plus the previous
 * row's hash. Editing, deleting, inserting or reordering a row breaks the
 * chain and is located by the integrity check.
 * user_id has no foreign key on purpose: the chain must never be rewritten
 * by a cascading update when a staff account is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('actor', 50);
            $table->string('action', 60)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at');
            $table->char('prev_hash', 64);
            $table->char('hash', 64)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
