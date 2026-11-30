<?php

namespace App\Services;

use App\Models\Cinema;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Seat;
use App\Models\Showtime;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShowtimeService
{
    /**
     * Create a new showtime and its seat prices.
     */
    public function create(array $data): Showtime
    {
        return DB::transaction(function () use ($data) {

            $movie = Movie::findOrFail($data['movie_id']);
            $cinema = Cinema::findOrFail($data['cinema_id']);

            // Lock the hall to help prevent concurrent schedule conflicts.
            $hall = Hall::whereKey($data['hall_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateReferences($movie, $cinema, $hall);

            $status = $data['status'] ?? 'SCHEDULED';

            if ($status === 'SCHEDULED') {
                $this->ensureNoScheduleConflict(
                    $hall,
                    $data['start_time'],
                    $data['end_time']
                );
            }

            $this->validateSeatPrices(
                $hall,
                $data['seat_prices']
            );

            $showtime = Showtime::create([
                'movie_id' => $movie->id,
                'cinema_id' => $cinema->id,
                'hall_id' => $hall->id,
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'status' => $status,
            ]);

            foreach ($data['seat_prices'] as $price) {
                $showtime->seatPrices()->create([
                    'seat_type' => $price['seat_type'],
                    'price' => $price['price'],
                    'currency' => $price['currency'] ?? 'USD',
                ]);
            }

            return $showtime->refresh()->load([
                'movie',
                'cinema',
                'hall',
                'seatPrices',
            ]);
        });
    }

    /**
     * Update a showtime and optionally replace its seat prices.
     */
    public function update(
        Showtime $showtime,
        array $data
    ): Showtime {
        return DB::transaction(function () use ($showtime, $data) {

            $showtime = Showtime::whereKey($showtime->id)
                ->lockForUpdate()
                ->firstOrFail();

            $movie = Movie::findOrFail(
                $data['movie_id'] ?? $showtime->movie_id
            );

            $cinema = Cinema::findOrFail(
                $data['cinema_id'] ?? $showtime->cinema_id
            );

            $hall = Hall::whereKey(
                $data['hall_id'] ?? $showtime->hall_id
            )
                ->lockForUpdate()
                ->firstOrFail();

            $this->validateReferences($movie, $cinema, $hall);

            $startTime = $data['start_time']
                ?? $showtime->start_time;

            $endTime = $data['end_time']
                ?? $showtime->end_time;

            $status = $data['status']
                ?? $showtime->status;

            if ($status === 'SCHEDULED') {
                $this->ensureNoScheduleConflict(
                    $hall,
                    $startTime,
                    $endTime,
                    $showtime->id
                );
            }

            $seatPrices = $data['seat_prices'] ?? null;

            if ($seatPrices === null) {
                $seatPrices = $showtime->seatPrices()
                    ->get()
                    ->map(fn ($price) => [
                        'seat_type' => $price->seat_type,
                    ])
                    ->toArray();

                $this->validateSeatPrices(
                    $hall,
                    $seatPrices
                );
            } else {
                $this->validateSeatPrices(
                    $hall,
                    $seatPrices
                );
            }

            $showtime->update([
                'movie_id' => $movie->id,
                'cinema_id' => $cinema->id,
                'hall_id' => $hall->id,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'status' => $status,
            ]);

            // Replace prices only when the request includes seat_prices.
            if (array_key_exists('seat_prices', $data)) {
                $showtime->seatPrices()->delete();

                foreach ($data['seat_prices'] as $price) {
                    $showtime->seatPrices()->create([
                        'seat_type' => $price['seat_type'],
                        'price' => $price['price'],
                        'currency' => $price['currency'] ?? 'USD',
                    ]);
                }
            }

            return $showtime->refresh()->load([
                'movie',
                'cinema',
                'hall',
                'seatPrices',
            ]);
        });
    }

    /**
     * Validate movie, cinema and hall.
     */
    private function validateReferences(
        Movie $movie,
        Cinema $cinema,
        Hall $hall
    ): void {
        if ($movie->status !== 'PUBLISHED') {
            throw ValidationException::withMessages([
                'movie_id' => [
                    'Only published movies can have showtimes.',
                ],
            ]);
        }

        if (!$cinema->isActive()) {
            throw ValidationException::withMessages([
                'cinema_id' => [
                    'This cinema is not active.',
                ],
            ]);
        }

        if (!$hall->isActive()) {
            throw ValidationException::withMessages([
                'hall_id' => [
                    'This hall is not active.',
                ],
            ]);
        }

        if ((int) $hall->cinema_id !== (int) $cinema->id) {
            throw ValidationException::withMessages([
                'hall_id' => [
                    'This hall does not belong to the selected cinema.',
                ],
            ]);
        }
    }

    /**
     * Prevent overlapping scheduled showtimes in the same hall.
     */
    private function ensureNoScheduleConflict(
        Hall $hall,
        $startTime,
        $endTime,
        ?int $ignoreShowtimeId = null
    ): void {
        $query = Showtime::where('hall_id', $hall->id)
            ->where('status', 'SCHEDULED')
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime);

        if ($ignoreShowtimeId !== null) {
            $query->where('id', '!=', $ignoreShowtimeId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'start_time' => [
                    'This hall already has a scheduled showtime during the selected period.',
                ],
            ]);
        }
    }

    /**
     * Ensure prices match the active seat types in the hall.
     */
    private function validateSeatPrices(
        Hall $hall,
        array $prices
    ): void {
        $availableTypes = Seat::where('hall_id', $hall->id)
            ->where('status', 'ACTIVE')
            ->distinct()
            ->orderBy('seat_type')
            ->pluck('seat_type')
            ->toArray();

        $pricedTypes = collect($prices)
            ->pluck('seat_type')
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        sort($availableTypes);

        if (empty($availableTypes)) {
            throw ValidationException::withMessages([
                'hall_id' => [
                    'This hall does not have any active seats.',
                ],
            ]);
        }

        if ($availableTypes !== $pricedTypes) {
            throw ValidationException::withMessages([
                'seat_prices' => [
                    'Seat prices must match all active seat types in the selected hall. Available types: '
                    . implode(', ', $availableTypes),
                ],
            ]);
        }
    }
}
