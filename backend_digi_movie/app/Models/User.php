<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Mass assignable attributes.
     */

    protected $fillable = [
        'full_name',
        'email',
        'password',
        'phone',
        'role',
        'status',
        'is_super_admin',
        'must_change_password',
    ];

    /**
     * Hidden attributes for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attribute casting.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Check whether user is an Admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'ADMIN'; 
    }

    /**
     * Check whether user is Staff.
     */
    public function isStaff(): bool
    {
        return $this->role === 'STAFF';
    }

    /**
     * Check whether user is Customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === 'CUSTOMER';
    }

    /**
     * Check whether user is Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin;
    }

    public function cinemas()
    {
        return $this->belongsToMany(
            Cinema::class,
            'cinema_staff'
        )->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | Booking Relationships
    |--------------------------------------------------------------------------
    */

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    public function seatHolds(): HasMany
    {
        return $this->hasMany(SeatHold::class, 'user_id');
    }
}


