<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Registered visitor (IT0049 "customers" table).
 */
class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['full_name', 'email', 'phone'];

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function faceTemplate(): HasOne
    {
        return $this->hasOne(FaceTemplate::class);
    }

    /**
     * Masked contact details for desk views (least privilege).
     */
    protected function maskedEmail(): Attribute
    {
        return Attribute::get(function () {
            [$local, $domain] = array_pad(explode('@', (string) $this->email, 2), 2, '');

            return Str::substr($local, 0, 2).str_repeat('•', max(Str::length($local) - 2, 1)).'@'.$domain;
        });
    }

    protected function maskedPhone(): Attribute
    {
        return Attribute::get(fn () => $this->phone
            ? str_repeat('•', max(Str::length($this->phone) - 4, 0)).Str::substr($this->phone, -4)
            : null);
    }
}
