<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One pass issuance at the desk (IT0049 "sales" table).
 * Sales are append-only: there is no updated_at and no edit screen.
 */
class Sale extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['product_id', 'customer_id', 'sold_by', 'quantity', 'unit_price', 'total_price'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        // Archived pass types still show in history.
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    public function pass(): HasOne
    {
        return $this->hasOne(Pass::class);
    }
}
