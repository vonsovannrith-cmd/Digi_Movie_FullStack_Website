<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    protected $fillable = [
        'booking_seat_id',
        'ticket_code',
        'qr_token_hash',
        'qr_token_encrypted',
        'status',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    public function bookingSeat(): BelongsTo
    {
        return $this->belongsTo(BookingSeat::class);
    }

    public function isValid(): bool
    {
        return $this->status === 'VALID';
    }

    public function isUsed(): bool
    {
        return $this->status === 'USED';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'CANCELLED';
    }
}