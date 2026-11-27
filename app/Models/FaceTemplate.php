<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Encrypted 128-number face descriptor for one consenting adult visitor.
 * The descriptor is never sent back to any browser.
 */
class FaceTemplate extends Model
{
    protected $fillable = ['customer_id', 'descriptor', 'consented_at', 'enrolled_by'];

    protected $hidden = ['descriptor'];

    protected function casts(): array
    {
        return [
            'descriptor' => 'encrypted:array',
            'consented_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function enrolledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'enrolled_by');
    }
}
