<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_MANAGER = 'manager';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'no_telepon',
        'password_hash',
        'role',
        'status_aktif',
    ];

    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
            'password_hash' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isActive(): bool
    {
        return (bool) $this->status_aktif;
    }

    public function bookingsHandled(): HasMany
    {
        return $this->hasMany(Booking::class, 'id_petugas', 'id_user');
    }
}
