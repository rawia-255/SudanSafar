<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seat extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'seat_number',
        'status', // available | booked
    ];

    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function booking()
    {
        return $this->hasOne(Booking::class, 'seat_number', 'seat_number')
                    ->where('trip_id', $this->trip_id);
    }
}
