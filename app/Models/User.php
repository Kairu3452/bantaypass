<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * Staff account (IT0049 "users" table).
 * role: admin = property manager, guard = security guard at the desk.
 */
class User extends Authenticatable
{
    use HasFactory;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_GUARD = 'guard';

    public const ROLES = [
        self::ROLE_ADMIN => 'Property Manager (Admin)',
        self::ROLE_GUARD => 'Security Guard',
    ];

    protected $fillable = ['username', 'full_name', 'password', 'avatar', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'sold_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? Str::headline($this->role);
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(fn () => $this->avatar ? asset('storage/'.$this->avatar) : null);
    }

    protected function initials(): Attribute
    {
        return Attribute::get(function () {
            $parts = preg_split('/\s+/', trim((string) $this->full_name)) ?: [];
            $first = $parts[0] ?? '';
            $last = count($parts) > 1 ? end($parts) : '';

            return Str::upper(Str::substr($first, 0, 1).Str::substr($last, 0, 1));
        });
    }
}
