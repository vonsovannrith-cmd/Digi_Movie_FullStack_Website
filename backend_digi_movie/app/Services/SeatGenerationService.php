<?php

namespace App\Services;

use App\Models\Hall;
use App\Models\Seat;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeatGenerationService
{
    public function generate(
        Hall $hall,
        int $rows,
        int $seatsPerRow,
        string $seatType = 'STANDARD'
    ): array {
        if ($rows < 1 || $rows > 26) {
            throw ValidationException::withMessages([
                'rows' => 'Rows must be between 1 and 26.',
            ]);
        }

        if ($seatsPerRow < 1 || $seatsPerRow > 30) {
            throw ValidationException::withMessages([
                'seats_per_row' => 'Seats per row must be between 1 and 30.',
            ]);
        }

        if (!in_array($seatType, ['STANDARD', 'VIP', 'COUPLE'], true)) {
            throw ValidationException::withMessages([
                'seat_type' => 'Invalid seat type.',
            ]);
        }

        return DB::transaction(function () use (
            $hall,
            $rows,
            $seatsPerRow,
            $seatType
        ) {
            // Do not overwrite an existing seat layout.
            if ($hall->seats()->exists()) {
                throw ValidationException::withMessages([
                    'hall' => 'This hall already has seats.',
                ]);
            }

            $seats = [];

            for ($row = 0; $row < $rows; $row++) {
                $rowLabel = chr(65 + $row);

                for ($position = 1; $position <= $seatsPerRow; $position++) {
                    $seats[] = [
                        'hall_id' => $hall->id,
                        'seat_number' => $rowLabel . $position,
                        'row_label' => $rowLabel,
                        'seat_position' => $position,
                        'seat_type' => $seatType,
                        'status' => 'ACTIVE',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            Seat::insert($seats);

            $hall->update([
                'total_seats' => count($seats),
            ]);

            return [
                'hall_id' => $hall->id,
                'hall_name' => $hall->name,
                'rows' => $rows,
                'seats_per_row' => $seatsPerRow,
                'total_seats' => count($seats),
                'seat_type' => $seatType,
            ];
        });
    }
}
