<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function createPayment(int $userId, int $bookingId): Payment
    {
        return DB::transaction(function () use ($userId, $bookingId) {

            $booking = Booking::whereKey($bookingId)
                ->lockForUpdate()
                ->firstOrFail();

            // Only the booking owner can pay.
            if ($booking->customer_id !== $userId) {
                throw ValidationException::withMessages([
                    'booking_id' => 'You cannot pay for this booking.',
                ]);
            }

            // Booking must still be pending.
            if ($booking->status !== 'PENDING') {
                throw ValidationException::withMessages([
                    'booking_id' => 'This booking is not available for payment.',
                ]);
            }

            // Booking must not be expired.
            if ($booking->expires_at === null || $booking->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'booking_id' => 'This booking has expired.',
                ]);
            }

            // Do not create another payment if already paid.
            $paidPayment = Payment::where('booking_id', $booking->id)
                ->where('status', 'PAID')
                ->exists();

            if ($paidPayment) {
                throw ValidationException::withMessages([
                    'booking_id' => 'This booking has already been paid.',
                ]);
            }

            // Reuse an existing pending payment if it is still valid.
            $pendingPayment = Payment::where('booking_id', $booking->id)
                ->where('status', 'PENDING')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($pendingPayment) {
                if (!$pendingPayment->isExpired()) {
                    return $pendingPayment;
                }

                $pendingPayment->update([
                    'status' => 'EXPIRED',
                ]);
            }

            // Payment cannot outlive the booking.
            $paymentExpiry = now()->addMinutes(10);

            if ($booking->expires_at->lt($paymentExpiry)) {
                $paymentExpiry = $booking->expires_at;
            }

            return Payment::create([
                'booking_id' => $booking->id,
                'provider' => 'BAKONG',
                'amount' => $booking->total_amount,
                'currency' => $booking->currency,
                'status' => 'PENDING',
                'expires_at' => $paymentExpiry,
                'metadata' => [
                    'booking_code' => $booking->booking_code,
                    'purpose' => 'MOVIE_BOOKING',
                ],
            ]);
        }, 3);
    }
}
