<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TicketGenerationService
{
    public function generateForBooking(int $bookingId): array
    {
        return DB::transaction(function () use ($bookingId) {

            $booking = Booking::query()
                ->lockForUpdate()
                ->findOrFail($bookingId);

            if (
                $booking->status !== 'CONFIRMED' ||
                $booking->paid_at === null
            ) {
                throw new RuntimeException(
                    'Tickets can only be generated for paid and confirmed bookings.'
                );
            }

            $bookingSeats = $booking->bookingSeats()
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            if ($bookingSeats->isEmpty()) {
                throw new RuntimeException(
                    'This booking has no seats.'
                );
            }

            $tickets = [];

            foreach ($bookingSeats as $bookingSeat) {

                if ($bookingSeat->status !== 'CONFIRMED') {
                    throw new RuntimeException(
                        'All booking seats must be confirmed before ticket generation.'
                    );
                }

                $ticket = Ticket::where(
                    'booking_seat_id',
                    $bookingSeat->id
                )->first();

                if ($ticket) {
                    $qrToken = $ticket->qr_token_encrypted
                        ? Crypt::decryptString(
                            $ticket->qr_token_encrypted
                        )
                        : null;

                    $tickets[] = [
                        'ticket_id' => $ticket->id,
                        'booking_seat_id' => $bookingSeat->id,
                        'ticket_code' => $ticket->ticket_code,
                        'status' => $ticket->status,
                        'qr_token' => $qrToken,
                        'is_new' => false,
                    ];

                    continue;
                }

                $rawToken = bin2hex(random_bytes(32));

                $ticket = Ticket::create([
                    'booking_seat_id' => $bookingSeat->id,
                    'ticket_code' => 'DMT-'
                        . now()->format('ymd')
                        . '-'
                        . Str::upper(Str::random(10)),

                    'qr_token_hash' => hash(
                        'sha256',
                        $rawToken
                    ),

                    'qr_token_encrypted' => Crypt::encryptString(
                        $rawToken
                    ),

                    'status' => 'VALID',
                ]);

                $tickets[] = [
                    'ticket_id' => $ticket->id,
                    'booking_seat_id' => $bookingSeat->id,
                    'ticket_code' => $ticket->ticket_code,
                    'status' => $ticket->status,
                    'qr_token' => $rawToken,
                    'is_new' => true,
                ];
            }

            return $tickets;

        }, 3);
    }
}