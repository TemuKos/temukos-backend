<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BoardingHouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'address',
        'city',
        'province',
        'postal_code',
        'latitude',
        'longitude',
        'general_facilities',
        'rules',
        'near_location',
        'electricity',
        'images',
        'is_active',
    ];

    protected $casts = [
        'general_facilities' => 'array',
        'near_location'      => 'array',
        'images'             => 'array',
        'is_active'          => 'boolean',
        'latitude'           => 'float',
        'longitude'          => 'float',
    ];

    // Auto-generate slug dari name saat create
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->name) . '-' . Str::random(6);
            }
        });
    }

    // Relasi: kos dimiliki oleh satu user (pemilik)
    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi: satu kos punya banyak kamar
    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    // Relasi: satu kos punya banyak booking (via rooms)
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Scope: hanya kos yang aktif
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Scope: filter berdasarkan kota
    public function scopeInCity($query, string $city)
    {
        return $query->where('city', 'like', "%{$city}%");
    }
}
