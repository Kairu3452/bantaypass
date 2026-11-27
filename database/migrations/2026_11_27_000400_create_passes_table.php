<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BantayPass M1/M3: every sale issues one Ed25519-signed, single-use QR pass.
 * The signed token holds only a random pass code, the property ID, the number
 * of people admitted, and the validity window. No name, no unit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('passes', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('sale_id')->unique();
            $table->char('pass_code', 32)->unique();
            $table->unsignedSmallInteger('admits');
            $table->dateTime('valid_from');
            $table->dateTime('valid_until');
            $table->string('signature', 128);
            $table->string('status', 16)->default('active')->index();
            $table->dateTime('checked_in_at')->nullable();
            $table->unsignedInteger('checked_in_by')->nullable();
            $table->string('verification_method', 20)->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->unsignedInteger('checked_out_by')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->unsignedInteger('revoked_by')->nullable();
            $table->string('revoke_reason', 255)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnDelete();
            $table->foreign('checked_in_by')->references('id')->on('users');
            $table->foreign('checked_out_by')->references('id')->on('users');
            $table->foreign('revoked_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passes');
    }
};
