<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'from_state',
        'to_state',
        'departure_time',
        'departure_date',
        'price',
        'total_seats',
        'available_seats',
        'status',        // active | cancelled | completed
        'bus_type',
        'notes',
    ];

    protected $casts = [
        'departure_date' => 'date',
        'departure_time' => 'string',
        'price'          => 'decimal:2',
    ];

    // -------------------------------------------------------
    // Relations
    // -------------------------------------------------------

    public function company()
    {
        return $this->belongsTo(User::class, 'company_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function seats()
    {
        return $this->hasMany(Seat::class);
    }

    // -------------------------------------------------------
    // Scopes
    // -------------------------------------------------------

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeSearch($query, $from, $to, $date)
    {
        return $query->active()
            ->where('from_state', $from)
            ->where('to_state', $to)
            ->where('departure_date', $date)
            ->where('available_seats', '>', 0);
    }
}
