<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\BookingSeat;
use App\Models\Seat;
use App\Models\SeatHold;
use App\Models\Showtime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Http\Requests\StoreSeatHoldRequest;
use App\Services\BookingService;
use App\Http\Requests\ReleaseSeatHoldRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Services\CustomerCancellationService;
use App\Notifications\BookingNotification;

class CustomerBookingController extends Controller

{
    /**
     * Display seat availability for a showtime.
     */
    public function seats(
        Request $request,
        int $showtime
    ): JsonResponse {
        $showtime = Showtime::query()
            ->with([
                'movie:id,title,poster_url,duration_minutes,status',
                'cinema:id,name,branch_code,status',
                'hall:id,cinema_id,name,hall_type,total_seats,status',
                'seatPrices',
            ])
            ->findOrFail($showtime);

        // Validate showtime availability.
        if (
            $showtime->status !== 'SCHEDULED' ||
            !$showtime->start_time->isFuture() ||
            !$showtime->movie ||
            $showtime->movie->status !== 'PUBLISHED' ||
            !$showtime->cinema ||
            !$showtime->cinema->isActive() ||
            !$showtime->hall ||
            !$showtime->hall->isActive() ||
            (int) $showtime->hall->cinema_id !== (int) $showtime->cinema_id
        ) {
            return response()->json([
                'message' => 'This showtime is not available.',
            ], 404);
        }

        $now = now();

        // Get every seat in this hall.
        $seats = Seat::query()
            ->where('hall_id', $showtime->hall_id)
            ->orderBy('row_label')
            ->orderBy('seat_position')
            ->get();

        $seatIds = $seats->pluck('id');

        // Get seats already reserved or confirmed.
        $bookedSeatIds = BookingSeat::query()
            ->where('showtime_id', $showtime->id)
            ->whereIn('seat_id', $seatIds)
            ->whereIn('status', ['RESERVED', 'CONFIRMED'])
            ->pluck('seat_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        // Get active, unexpired holds.
        $activeHolds = SeatHold::query()
            ->where('showtime_id', $showtime->id)
            ->whereIn('seat_id', $seatIds)
            ->where('status', 'ACTIVE')
            ->where('expires_at', '>', $now)
            ->get(['seat_id', 'user_id', 'expires_at'])
            ->keyBy('seat_id');

        // Get ticket prices by seat type.
        $prices = $showtime->seatPrices->keyBy('seat_type');

        // Build the seat map.
        $seatMap = $seats->map(function ($seat) use (
            $bookedSeatIds,
            $activeHolds,
            $prices,
            $request
        ) {
            $status = 'AVAILABLE';
            $isHeldByMe = false;

            if (!$seat->isActive()) {
                $status = 'INACTIVE';
            } elseif (in_array(
                (int) $seat->id,
                $bookedSeatIds,
                true
            )) {
                $status = 'RESERVED';
            } elseif ($activeHolds->has($seat->id)) {
                $status = 'HELD';

                $hold = $activeHolds->get($seat->id);

                $isHeldByMe = (int) $hold->user_id
                    === (int) $request->user()->id;
            }

            $price = $prices->get($seat->seat_type);

            return [
                'id' => $seat->id,
                'seat_number' => $seat->seat_number,
                'row_label' => $seat->row_label,
                'seat_position' => $seat->seat_position,
                'seat_type' => $seat->seat_type,
                'status' => $status,
                'is_held_by_me' => $isHeldByMe,
                'price' => $price?->price,
                'currency' => $price?->currency,
            ];
        });

        return response()->json([
            'message' => 'Seat availability retrieved successfully.',
            'data' => [
                'showtime' => [
                    'id' => $showtime->id,
                    'start_time' => $showtime->start_time,
                    'end_time' => $showtime->end_time,
                ],
                'movie' => $showtime->movie,
                'cinema' => $showtime->cinema,
                'hall' => $showtime->hall,
                'seats' => $seatMap,
            ],
        ]);
    }

        /**
     * Temporarily hold selected seats for 10 minutes.
     */
    public function holdSeats(
        StoreSeatHoldRequest $request,
        BookingService $bookingService
    ): JsonResponse {
        $validated = $request->validated();

        $holds = $bookingService->holdSeats(
            (int) $request->user()->id,
            (int) $validated['showtime_id'],
            $validated['seat_ids']
        );

        return response()->json([
            'message' => 'Seats held successfully for 10 minutes.',
            'data' => $holds->map(function ($hold) {
                return [
                    'id' => $hold->id,
                    'seat_id' => $hold->seat_id,
                    'seat_number' => $hold->seat?->seat_number,
                    'status' => $hold->status,
                    'expires_at' => $hold->expires_at,
                ];
            })->values(),
        ], 201);
    }

    /**
     * Release seats held by the authenticated customer.
     */
    public function releaseSeats(
        ReleaseSeatHoldRequest $request,
        BookingService $bookingService
    ): JsonResponse {
        $validated = $request->validated();

        $releasedCount = $bookingService->releaseSeats(
            (int) $request->user()->id,
            (int) $validated['showtime_id'],
            $validated['seat_ids']
        );

        return response()->json([
            'message' => $releasedCount > 0
                ? 'Seats released successfully.'
                : 'No active seat holds were found for the selected seats.',
            'data' => [
                'released_count' => $releasedCount,
            ],
        ]);
    }

        /**
     * Create a pending booking from active seat holds.
     */
    public function createBooking(
        StoreBookingRequest $request,
        BookingService $bookingService
    ): JsonResponse {
        $validated = $request->validated();

        $booking = $bookingService->createBooking(
            (int) $request->user()->id,
            (int) $validated['showtime_id'],
            $validated['seat_ids']
        );

        $request->user()->notify(
            new BookingNotification(
                (int) $booking->id,
                (string) $booking->booking_code,
                (string) $booking->status,
                'Your booking ' . $booking->booking_code . ' has been created successfully.'
            )
        );

        $booking->load([
            'showtime.movie',
            'showtime.cinema',
            'showtime.hall',
            'bookingSeats.seat',
        ]);

        return response()->json([
            'message' => 'Booking created successfully.',
            'data' => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'status' => $booking->status,
                'subtotal' => $booking->subtotal,
                'discount_amount' => $booking->discount_amount,
                'total_amount' => $booking->total_amount,
                'currency' => $booking->currency,
                'expires_at' => $booking->expires_at,
                'showtime' => [
                    'id' => $booking->showtime->id,
                    'start_time' => $booking->showtime->start_time,
                    'movie' => $booking->showtime->movie->title,
                    'cinema' => $booking->showtime->cinema->name,
                    'hall' => $booking->showtime->hall->name,
                ],
                'seats' => $booking->bookingSeats->map(
                    function ($bookingSeat) {
                        return [
                            'seat_id' => $bookingSeat->seat_id,
                            'seat_number' => $bookingSeat->seat?->seat_number,
                            'seat_type' => $bookingSeat->seat_type,
                            'unit_price' => $bookingSeat->unit_price,
                            'currency' => $bookingSeat->currency,
                            'status' => $bookingSeat->status,
                        ];
                    }
                )->values(),
            ],
        ], 201);
    }

    public function cancelBooking(
        Request $request,
        int $booking,
        CustomerCancellationService $cancellationService
    ): JsonResponse {
        $cancelledBooking = $cancellationService->cancel(
            (int) $request->user()->id,
            $booking
        );

        $request->user()->notify(
            new BookingNotification(
                (int) $cancelledBooking->id,
                (string) $cancelledBooking->booking_code,
                (string) $cancelledBooking->status,
                'Your booking ' . $cancelledBooking->booking_code . ' has been cancelled successfully.'
            )
        );

        return response()->json([
            'message' => 'Booking cancelled successfully.',
            'data' => [
                'id' => $cancelledBooking->id,
                'booking_code' => $cancelledBooking->booking_code,
                'status' => $cancelledBooking->status,
                'total_amount' => $cancelledBooking->total_amount,
                'currency' => $cancelledBooking->currency,
            ],
        ]);
    }
}
