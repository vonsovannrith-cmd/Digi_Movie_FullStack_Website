<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Showtime;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicShowtimeController extends Controller
{
    /**
     * Base query for publicly available showtimes.
     */
    private function publicQuery(): Builder
    {
        return Showtime::query()
            ->where('showtimes.status', 'SCHEDULED')
            ->where('showtimes.start_time', '>=', now())

            ->whereHas('movie', function ($query) {
                $query->where('status', 'PUBLISHED');
            })

            ->whereHas('cinema', function ($query) {
                $query->where('status', 'ACTIVE');
            })

            ->whereHas('hall', function ($query) {
                $query
                    ->where('status', 'ACTIVE')
                    ->whereColumn(
                        'halls.cinema_id',
                        'showtimes.cinema_id'
                    );
            })

            ->with([
                'movie:id,title,poster_url,duration_minutes,age_rating,release_date',

                'cinema:id,branch_code,name,address,city,province,country',

                'hall:id,cinema_id,name,hall_type,total_seats',

                'seatPrices',
            ]);
    }

    /**
     * Search and paginate upcoming public showtimes.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'movie_id' => ['sometimes', 'integer', 'exists:movies,id'],

            'cinema_id' => ['sometimes', 'integer', 'exists:cinemas,id'],

            'date' => ['sometimes', 'date_format:Y-m-d'],

            'per_page' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);

        $perPage = $validated['per_page'] ?? 12;

        $showtimes = $this->publicQuery()
            ->when(isset($validated['movie_id']), function ($query) use ($validated) {
                $query->where(
                    'showtimes.movie_id',
                    $validated['movie_id']
                );
            })

            ->when(isset($validated['cinema_id']), function ($query) use ($validated) {
                $query->where(
                    'showtimes.cinema_id',
                    $validated['cinema_id']
                );
            })

            ->when(isset($validated['date']), function ($query) use ($validated) {
                $query->whereDate(
                    'showtimes.start_time',
                    $validated['date']
                );
            })

            ->orderBy('showtimes.start_time')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'message' => 'Upcoming showtimes retrieved successfully.',
            'data' => $showtimes,
        ]);
    }

    /**
     * Display one publicly available showtime.
     */
    public function show(int $showtime): JsonResponse
    {
        $showtime = $this->publicQuery()
            ->findOrFail($showtime);

        return response()->json([
            'message' => 'Showtime details retrieved successfully.',
            'data' => $showtime,
        ]);
    }
}
