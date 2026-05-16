<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function isOwner(): bool
    {
        return $this->role === 'pemilik';
    }

    // Relasi: satu pemilik bisa punya banyak kos
    public function boardingHouses()
    {
        return $this->hasMany(BoardingHouse::class);
    }

    // Relasi: satu pencari bisa punya banyak booking
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Relasi: favorit kos
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    // Relasi: percakapan sebagai tenant
    public function conversationsAsTenant()
    {
        return $this->hasMany(Conversation::class, 'tenant_id');
    }

    // Relasi: percakapan sebagai owner
    public function conversationsAsOwner()
    {
        return $this->hasMany(Conversation::class, 'owner_id');
    }
}
