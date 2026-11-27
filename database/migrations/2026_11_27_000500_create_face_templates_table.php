<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * BantayPass M4: opt-in, one-to-one face verification.
 * Stores only an encrypted 128-number face descriptor per consenting adult
 * visitor. No photo is ever stored. Deleting the visitor or withdrawing
 * consent deletes the template.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_templates', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('customer_id')->unique();
            $table->text('descriptor');
            $table->dateTime('consented_at');
            $table->unsignedInteger('enrolled_by');
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('enrolled_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_templates');
    }
};
