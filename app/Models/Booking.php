<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'room_id',
        'boarding_house_id',
        'start_date',
        'duration_months',
        'end_date',
        'total_price',
        'status',
        'payment_status',
        'payment_method',
        'payment_proof',
        'notes',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'total_price' => 'float',
    ];

    // Relasi: booking dimiliki oleh satu pencari
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: booking untuk satu kamar
    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    // Relasi: booking terkait satu kos
    public function boardingHouse()
    {
        return $this->belongsTo(BoardingHouse::class);
    }
}
