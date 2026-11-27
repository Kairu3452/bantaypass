<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IT0049 schema: sales (pass issuances).
 * Same three foreign keys as the required schema. Extras:
 *  - unit_price: price snapshot at the time of sale, so later price edits
 *    do not change past totals.
 *  - customer_id is set to NULL if a visitor record is erased (privacy
 *    request); the transaction itself is kept for accounting.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('product_id');
            $table->unsignedInteger('customer_id')->nullable();
            $table->unsignedInteger('sold_by');
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->dateTime('created_at')->useCurrent()->index();

            $table->foreign('product_id')->references('id')->on('products');
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            $table->foreign('sold_by')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
