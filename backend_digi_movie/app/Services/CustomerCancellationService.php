<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerCancellationService
{
    public function cancel(int $userId, int $bookingId): Booking
    {
        return DB::transaction(function () use ($userId, $bookingId) {

            $booking = Booking::query()
                ->where('customer_id', $userId)
                ->lockForUpdate()
                ->findOrFail($bookingId);

            if ($booking->status !== 'PENDING') {
                throw ValidationException::withMessages([
                    'booking' => 'Only pending bookings can be cancelled.',
                ]);
            }

            if (
                $booking->expires_at === null ||
                $booking->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'This booking has expired.',
                ]);
            }

            $paidPayment = $booking->payments()
                ->where('status', 'PAID')
                ->exists();

            if ($paidPayment || $booking->paid_at !== null) {
                throw ValidationException::withMessages([
                    'booking' => 'Paid bookings cannot be cancelled through this endpoint.',
                ]);
            }

            $booking->payments()
                ->where('status', 'PENDING')
                ->update(['status' => 'CANCELLED']);

            $booking->bookingSeats()
                ->where('status', 'RESERVED')
                ->update(['status' => 'CANCELLED']);

            $booking->update([
                'status' => 'CANCELLED',
            ]);

            return $booking->fresh();
        }, 3);
    }
}