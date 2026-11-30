<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cinema extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [

        'branch_code',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'province',
        'country',
        'status',

    ];

    public function halls() 
    {
        return $this->hasMany(Hall::class);
    }

    public function staff() 
    {
        return $this->belongsToMany(
            User::class,
            'cinema_staff'
        )->withTimestamps();
    }

    public function isActive() : bool
    {
        return $this->status === 'ACTIVE';
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
