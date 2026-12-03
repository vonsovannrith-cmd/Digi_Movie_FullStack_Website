<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerTicketController extends Controller
{
    /**
     * List bookings belonging to the authenticated customer.
     */
    public function bookings(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->where('customer_id', $request->user()->id)
            ->with([
                'showtime.movie:id,title,poster_url,duration_minutes',
                'showtime.cinema:id,name,branch_code',
                'showtime.hall:id,name',
                'bookingSeats.seat:id,seat_number,row_label',
                'bookingSeats.ticket:id,booking_seat_id,ticket_code,status,used_at',
            ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Bookings retrieved successfully.',
            'data' => $bookings,
        ]);
    }

    /**
     * Show one booking belonging to the authenticated customer.
     */
    public function showBooking(
        Request $request,
        int $booking
    ): JsonResponse {
        $bookingData = Booking::query()
            ->where('customer_id', $request->user()->id)
            ->with([
                'showtime.movie:id,title,poster_url,duration_minutes',
                'showtime.cinema:id,name,branch_code',
                'showtime.hall:id,name',
                'bookingSeats.seat:id,seat_number,row_label',
                'bookingSeats.ticket:id,booking_seat_id,ticket_code,status,used_at',
                'payments:id,booking_id,provider,amount,currency,status,paid_at',
            ])
            ->findOrFail($booking);

        return response()->json([
            'message' => 'Booking retrieved successfully.',
            'data' => $bookingData,
        ]);
    }

    /**
     * Return tickets for a confirmed booking.
     */
    public function tickets(
        Request $request,
        int $booking
    ): JsonResponse {
        $bookingData = Booking::query()
            ->where('customer_id', $request->user()->id)
            ->with([
                'bookingSeats.seat:id,seat_number,row_label',
                'bookingSeats.ticket',
                'showtime.movie:id,title,poster_url',
                'showtime.cinema:id,name,branch_code',
                'showtime.hall:id,name',
            ])
            ->findOrFail($booking);

        if (
            $bookingData->status !== 'CONFIRMED' ||
            $bookingData->paid_at === null
        ) {
            return response()->json([
                'message' => 'Tickets are available only after successful payment.',
            ], 422);
        }

        $tickets = $bookingData->bookingSeats
            ->map(function ($bookingSeat) {
                $ticket = $bookingSeat->ticket;

                if (!$ticket) {
                    return null;
                }

                return [
                    'ticket_id' => $ticket->id,
                    'ticket_code' => $ticket->ticket_code,
                    'status' => $ticket->status,
                    'used_at' => $ticket->used_at,
                    'seat_number' => $bookingSeat->seat?->seat_number,
                    'seat_type' => $bookingSeat->seat_type,
                    'qr_token' => $ticket->qr_token_encrypted
                        ? \Illuminate\Support\Facades\Crypt::decryptString(
                            $ticket->qr_token_encrypted
                        )
                        : null,
                ];
            })
            ->filter()
            ->values();

        return response()->json([
            'message' => 'Tickets retrieved successfully.',
            'data' => [
                'booking_code' => $bookingData->booking_code,
                'movie' => $bookingData->showtime->movie->title,
                'cinema' => $bookingData->showtime->cinema->name,
                'hall' => $bookingData->showtime->hall->name,
                'showtime' => $bookingData->showtime->start_time,
                'tickets' => $tickets,
            ],
        ]);
    }
}