<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShowtimeRequest;
use App\Http\Requests\Admin\UpdateShowtimeRequest;
use App\Models\Showtime;
use App\Services\ShowtimeService;
use Illuminate\Http\JsonResponse;

class ShowtimeController extends Controller
{
    public function __construct(
        private ShowtimeService $showtimeService
    ) {
    }

    /**
     * Display a paginated list of showtimes.
     */
    public function index(): JsonResponse
    {
        $showtimes = Showtime::with([
            'movie',
            'cinema',
            'hall',
            'seatPrices',
        ])
            ->latest()
            ->paginate(10);

        return response()->json([
            'message' => 'Showtimes retrieved successfully.',
            'data' => $showtimes,
        ]);
    }

    /**
     * Create a new showtime.
     */
    public function store(
        StoreShowtimeRequest $request
    ): JsonResponse {
        $showtime = $this->showtimeService->create(
            $request->validated()
        );

        return response()->json([
            'message' => 'Showtime created successfully.',
            'data' => $showtime,
        ], 201);
    }

    /**
     * Display one showtime.
     */
    public function show(Showtime $showtime): JsonResponse
    {
        $showtime->load([
            'movie',
            'cinema',
            'hall',
            'seatPrices',
        ]);

        return response()->json([
            'message' => 'Showtime retrieved successfully.',
            'data' => $showtime,
        ]);
    }

    /**
     * Update an existing showtime.
     */
    public function update(
        UpdateShowtimeRequest $request,
        Showtime $showtime
    ): JsonResponse {
        $updatedShowtime = $this->showtimeService->update(
            $showtime,
            $request->validated()
        );

        return response()->json([
            'message' => 'Showtime updated successfully.',
            'data' => $updatedShowtime,
        ]);
    }

    /**
     * Cancel a showtime instead of permanently deleting it.
    */
    public function destroy(Showtime $showtime): JsonResponse
    {
        if ($showtime->status === 'COMPLETED') {
            return response()->json([
                'message' => 'Completed showtimes cannot be cancelled.',
            ], 422);
        }

        if ($showtime->status === 'CANCELLED') {
            return response()->json([
                'message' => 'This showtime is already cancelled.',
            ], 422);
        }

        $showtime->update([
            'status' => 'CANCELLED',
        ]);

        return response()->json([
            'message' => 'Showtime cancelled successfully.',
            'data' => $showtime->fresh()->load([
                'movie',
                'cinema',
                'hall',
                'seatPrices',
            ]),
        ]);
    }
}
