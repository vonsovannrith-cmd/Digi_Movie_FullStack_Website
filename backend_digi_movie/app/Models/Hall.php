<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Hall extends Model
{
    use HasFactory;

    protected $fillable = [
        'cinema_id',
        'name',
        'hall_type',
        'total_seats',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_seats' => 'integer',
        ];
    }

    public function cinema()
    {
        return $this->belongsTo(Cinema::class);
    }

    public function seats()
    {
        return $this->hasMany(Seat::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }
}
