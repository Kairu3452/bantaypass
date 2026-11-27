<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IT0049 schema: products.
 * In BantayPass a "product" is a pass type sold at the desk (Guest Day Pass,
 * Visitor Parking, Contractor Work Permit). stock_quantity = slots available.
 * Extra columns: validity_hours (how long an issued pass stays valid),
 * updated_at, and deleted_at so a pass type can be archived without breaking
 * the sales that reference it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100);
            $table->decimal('price', 10, 2);
            $table->integer('stock_quantity')->default(0);
            $table->string('image', 255)->nullable();
            $table->unsignedSmallInteger('validity_hours')->default(24);
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('updated_at')->nullable();
            $table->dateTime('deleted_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
