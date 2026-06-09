<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Roles: user | company | admin
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',          // user | company | admin
        'status',        // active | inactive | blocked
        'company_name',  // only for company role
        'company_license',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
    ];

    // -------------------------------------------------------
    // Relations
    // -------------------------------------------------------

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function trips()
    {
        // Company user owns trips
        return $this->hasMany(Trip::class, 'company_id');
    }

    // -------------------------------------------------------
    // Helpers
    // -------------------------------------------------------

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCompany(): bool
    {
        return $this->role === 'company';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
