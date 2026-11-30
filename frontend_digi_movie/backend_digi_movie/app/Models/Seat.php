<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Seat extends Model
{
    use HasFactory;

    protected $fillable = [
        'hall_id',
        'seat_number',
        'row_label',
        'seat_position',
        'seat_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'seat_position' => 'integer',
        ];
    }

    public function hall()
    {
        return $this->belongsTo(Hall::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }
}
