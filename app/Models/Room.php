<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'boarding_house_id',
        'name',
        'type',
        'price_per_month',
        'capacity',
        'size',
        'specific_facilities',
        'images',
        'status',
    ];

    protected $casts = [
        'specific_facilities' => 'array',
        'images'              => 'array',
        'price_per_month'     => 'float',
    ];

    // Relasi: kamar milik satu kos
    public function boardingHouse()
    {
        return $this->belongsTo(BoardingHouse::class);
    }

    // Relasi: satu kamar bisa punya banyak booking (historis)
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Scope: hanya kamar yang tersedia
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    // Scope: filter rentang harga
    public function scopePriceBetween($query, float $min, float $max)
    {
        return $query->whereBetween('price_per_month', [$min, $max]);
    }
}
