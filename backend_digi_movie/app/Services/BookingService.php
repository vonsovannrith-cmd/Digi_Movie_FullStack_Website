<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\SeatHold;
use App\Models\Showtime;
use App\Models\ShowtimeSeatPrice;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /**
     * Hold selected seats for 10 minutes.
     */
    public function holdSeats(
        int $userId,
        int $showtimeId,
        array $seatIds
    ): Collection {
        $seatIds = array_values(array_unique(
            array_map('intval', $seatIds)
        ));

        if (empty($seatIds) || in_array(0, $seatIds, true)) {
            throw ValidationException::withMessages([
                'seats' => 'Please select at least one valid seat.',
            ]);
        }

        return DB::transaction(function () use (
            $userId,
            $showtimeId,
            $seatIds
        ) {
            // Use one consistent timestamp for this transaction.
            $now = now();

            // 1. Lock and validate customer.
            $user = User::query()
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$user->isCustomer() || $user->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'user' => 'Only active customers can hold seats.',
                ]);
            }

            // 2. Lock and validate showtime.
            $showtime = Showtime::query()
                ->with(['movie', 'cinema', 'hall', 'seatPrices'])
                ->whereKey($showtimeId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($showtime->status !== 'SCHEDULED') {
                throw ValidationException::withMessages([
                    'showtime' => 'This showtime is not available.',
                ]);
            }

            if (!$showtime->start_time->isFuture()) {
                throw ValidationException::withMessages([
                    'showtime' => 'This showtime has already started.',
                ]);
            }

            if (
                !$showtime->movie ||
                $showtime->movie->status !== 'PUBLISHED'
            ) {
                throw ValidationException::withMessages([
                    'movie' => 'This movie is not available.',
                ]);
            }

            if (
                !$showtime->cinema ||
                !$showtime->cinema->isActive() ||
                !$showtime->hall ||
                !$showtime->hall->isActive()
            ) {
                throw ValidationException::withMessages([
                    'showtime' => 'The cinema or hall is not active.',
                ]);
            }

            // 3. Lock selected seats.
            $seats = Seat::query()
                ->whereIn('id', $seatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($seats->count() !== count($seatIds)) {
                throw ValidationException::withMessages([
                    'seats' => 'One or more selected seats do not exist.',
                ]);
            }

            foreach ($seats as $seat) {
                if ((int) $seat->hall_id !== (int) $showtime->hall_id) {
                    throw ValidationException::withMessages([
                        'seats' => "Seat {$seat->seat_number} does not belong to this showtime hall.",
                    ]);
                }

                if (!$seat->isActive()) {
                    throw ValidationException::withMessages([
                        'seats' => "Seat {$seat->seat_number} is not active.",
                    ]);
                }

                $hasPrice = $showtime->seatPrices->contains(
                    fn ($price) => $price->seat_type === $seat->seat_type
                );

                if (!$hasPrice) {
                    throw ValidationException::withMessages([
                        'seats' => "No ticket price is configured for {$seat->seat_type} seats.",
                    ]);
                }
            }

            // 4. Expire old active holds.
            SeatHold::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '<=', $now)
                ->update([
                    'status' => 'EXPIRED',
                    'updated_at' => $now,
                ]);

            // 5. Check whether seats are already booked.
            $bookedSeat = BookingSeat::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->whereIn('status', ['RESERVED', 'CONFIRMED'])
                ->first();

            if ($bookedSeat) {
                throw ValidationException::withMessages([
                    'seats' => 'One or more selected seats have already been booked.',
                ]);
            }

            // 6. Check holds belonging to other customers.
            $otherHold = SeatHold::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '>', $now)
                ->where('user_id', '!=', $userId)
                ->first();

            if ($otherHold) {
                throw ValidationException::withMessages([
                    'seats' => 'One or more selected seats are currently held by another customer.',
                ]);
            }

            // 7. Find existing active holds owned by this customer.
            $existingSeatIds = SeatHold::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('user_id', $userId)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '>', $now)
                ->pluck('seat_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // 8. Create missing seat holds.
            $newHolds = [];

            foreach ($seats as $seat) {
                if (in_array((int) $seat->id, $existingSeatIds, true)) {
                    continue;
                }

                $newHolds[] = [
                    'showtime_id' => $showtimeId,
                    'seat_id' => $seat->id,
                    'user_id' => $userId,
                    'status' => 'ACTIVE',
                    'expires_at' => $now->copy()->addMinutes(10),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if (!empty($newHolds)) {
                SeatHold::insert($newHolds);
            }

            // 9. Return active holds.
            return SeatHold::query()
                ->with(['seat', 'showtime'])
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('user_id', $userId)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '>', $now)
                ->orderBy('seat_id')
                ->get();
        }, 3);
    }

    /**
     * Release active holds owned by a customer.
     */
    public function releaseSeats(
        int $userId,
        int $showtimeId,
        array $seatIds
    ): int {
        $seatIds = array_values(array_unique(
            array_map('intval', $seatIds)
        ));

        if (empty($seatIds)) {
            return 0;
        }

        $now = now();

        return SeatHold::query()
            ->where('user_id', $userId)
            ->where('showtime_id', $showtimeId)
            ->whereIn('seat_id', $seatIds)
            ->where('status', 'ACTIVE')
            ->update([
                'status' => 'RELEASED',
                'updated_at' => $now,
            ]);
    }

    /**
     * Convert active seat holds into a pending booking.
     *
     * Prices are always loaded from the database.
     */
    public function createBooking(
        int $userId,
        int $showtimeId,
        array $seatIds
    ): Booking {
        $seatIds = array_values(array_unique(
            array_map('intval', $seatIds)
        ));

        if (empty($seatIds) || in_array(0, $seatIds, true)) {
            throw ValidationException::withMessages([
                'seats' => 'Please select at least one valid seat.',
            ]);
        }

        return DB::transaction(function () use (
            $userId,
            $showtimeId,
            $seatIds
        ) {
            // Use one consistent timestamp for this transaction.
            $now = now();

            // 1. Lock and validate customer.
            $user = User::query()
                ->whereKey($userId)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$user->isCustomer() || $user->status !== 'ACTIVE') {
                throw ValidationException::withMessages([
                    'user' => 'Only active customers can create bookings.',
                ]);
            }

            // 2. Lock and validate showtime.
            $showtime = Showtime::query()
                ->with(['movie', 'cinema', 'hall'])
                ->whereKey($showtimeId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($showtime->status !== 'SCHEDULED') {
                throw ValidationException::withMessages([
                    'showtime' => 'This showtime is not available.',
                ]);
            }

            if (!$showtime->start_time->isFuture()) {
                throw ValidationException::withMessages([
                    'showtime' => 'This showtime has already started.',
                ]);
            }

            if (
                !$showtime->movie ||
                $showtime->movie->status !== 'PUBLISHED'
            ) {
                throw ValidationException::withMessages([
                    'movie' => 'This movie is not available.',
                ]);
            }

            if (
                !$showtime->cinema ||
                !$showtime->cinema->isActive() ||
                !$showtime->hall ||
                !$showtime->hall->isActive()
            ) {
                throw ValidationException::withMessages([
                    'showtime' => 'The cinema or hall is not active.',
                ]);
            }

            // 3. Lock selected seats.
            $seats = Seat::query()
                ->whereIn('id', $seatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($seats->count() !== count($seatIds)) {
                throw ValidationException::withMessages([
                    'seats' => 'One or more selected seats do not exist.',
                ]);
            }

            foreach ($seats as $seat) {
                if ((int) $seat->hall_id !== (int) $showtime->hall_id) {
                    throw ValidationException::withMessages([
                        'seats' => "Seat {$seat->seat_number} does not belong to this showtime hall.",
                    ]);
                }

                if (!$seat->isActive()) {
                    throw ValidationException::withMessages([
                        'seats' => "Seat {$seat->seat_number} is not active.",
                    ]);
                }
            }

            // 4. Expire old holds before checking ownership.
            SeatHold::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '<=', $now)
                ->update([
                    'status' => 'EXPIRED',
                    'updated_at' => $now,
                ]);

            // 5. Lock valid active holds owned by this customer.
            $holds = SeatHold::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->where('user_id', $userId)
                ->where('status', 'ACTIVE')
                ->where('expires_at', '>', $now)
                ->orderBy('seat_id')
                ->lockForUpdate()
                ->get();

            $heldSeatIds = $holds
                ->pluck('seat_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (count($heldSeatIds) !== count($seatIds)) {
                throw ValidationException::withMessages([
                    'seats' => 'Your seat hold has expired or one or more seats are not held by you. Please select the seats again.',
                ]);
            }

            // 6. Ensure seats are not already reserved.
            $bookedSeat = BookingSeat::query()
                ->where('showtime_id', $showtimeId)
                ->whereIn('seat_id', $seatIds)
                ->whereIn('status', ['RESERVED', 'CONFIRMED'])
                ->exists();

            if ($bookedSeat) {
                throw ValidationException::withMessages([
                    'seats' => 'One or more selected seats have already been booked.',
                ]);
            }

            // 7. Load and lock ticket prices from the database.
            $prices = ShowtimeSeatPrice::query()
                ->where('showtime_id', $showtimeId)
                ->lockForUpdate()
                ->get()
                ->keyBy('seat_type');

            $currency = null;
            $subtotalCents = 0;
            $bookingSeatRows = [];

            foreach ($seats as $seat) {
                $price = $prices->get($seat->seat_type);

                if (!$price) {
                    throw ValidationException::withMessages([
                        'seats' => "No ticket price is configured for {$seat->seat_type} seats.",
                    ]);
                }

                if ($currency === null) {
                    $currency = $price->currency;
                } elseif ($currency !== $price->currency) {
                    throw ValidationException::withMessages([
                        'seats' => 'All selected seats must use the same currency.',
                    ]);
                }

                // Convert money to cents to avoid floating-point addition.
                $priceCents = (int) round(
                    (float) $price->price * 100
                );

                $subtotalCents += $priceCents;

                $bookingSeatRows[] = [
                    'seat_id' => $seat->id,
                    'showtime_id' => $showtimeId,
                    'seat_type' => $seat->seat_type,
                    'unit_price' => $price->price,
                    'currency' => $price->currency,
                    'status' => 'RESERVED',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // 8. Generate a unique booking code.
            do {
                $bookingCode = 'DM-'
                    . $now->format('ymdHis')
                    . '-'
                    . Str::upper(Str::random(6));
            } while (
                Booking::where('booking_code', $bookingCode)->exists()
            );

            // 9. Create pending booking with 10-minute expiration.
            $booking = Booking::create([
                'customer_id' => $userId,
                'showtime_id' => $showtimeId,
                'booking_code' => $bookingCode,
                'status' => 'PENDING',
                'subtotal' => number_format(
                    $subtotalCents / 100,
                    2,
                    '.',
                    ''
                ),
                'discount_amount' => '0.00',
                'total_amount' => number_format(
                    $subtotalCents / 100,
                    2,
                    '.',
                    ''
                ),
                'currency' => $currency,
                'expires_at' => $now->copy()->addMinutes(10),
            ]);

            // 10. Create reserved booking seats.
            foreach ($bookingSeatRows as &$row) {
                $row['booking_id'] = $booking->id;
            }
            unset($row);

            BookingSeat::insert($bookingSeatRows);

            // 11. Convert the active holds.
            $updatedHolds = SeatHold::query()
                ->whereIn('id', $holds->pluck('id'))
                ->where('status', 'ACTIVE')
                ->update([
                    'status' => 'CONVERTED',
                    'updated_at' => $now,
                ]);

            if ($updatedHolds !== count($seatIds)) {
                throw ValidationException::withMessages([
                    'seats' => 'Unable to convert all seat holds. Please try again.',
                ]);
            }

            // 12. Return booking with its seats.
            return $booking->load([
                'bookingSeats.seat',
                'showtime',
            ]);
        }, 3);
    }
}
