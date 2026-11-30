<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cinema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCinemaController extends Controller
{
    /**
     * Get all active cinema branches.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 12), 1), 30);

        $cinemas = Cinema::query()
            ->where('status', 'ACTIVE')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim($request->input('q'));

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery
                        ->where('name', 'ILIKE', "%{$keyword}%")
                        ->orWhere('branch_code', 'ILIKE', "%{$keyword}%")
                        ->orWhere('city', 'ILIKE', "%{$keyword}%")
                        ->orWhere('address', 'ILIKE', "%{$keyword}%");
                });
            })
            ->when($request->filled('city'), function ($query) use ($request) {
                $query->where('city', 'ILIKE', '%' . trim($request->input('city')) . '%');
            })
            ->withCount([
                'halls as active_halls_count' => function ($query) {
                    $query->where('status', 'ACTIVE');
                },
            ])
            ->orderBy('name')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Active cinemas retrieved successfully.',
            'data' => $cinemas,
        ]);
    }

    /**
     * Get one active cinema branch with halls and upcoming showtimes.
     */
    public function show(int $cinema): JsonResponse
    {
        $cinema = Cinema::query()
            ->where('status', 'ACTIVE')
            ->with([
                'halls' => function ($hallQuery) {
                    $hallQuery
                        ->where('status', 'ACTIVE')
                        ->withCount([
                            'seats as active_seats_count' => function ($seatQuery) {
                                $seatQuery->where('status', 'ACTIVE');
                            },
                        ])
                        ->with([
                            'showtimes' => function ($showtimeQuery) {
                                $showtimeQuery
                                    ->where('status', 'SCHEDULED')
                                    ->where('start_time', '>=', now())
                                    ->whereHas('movie', function ($movieQuery) {
                                        $movieQuery->where('status', 'PUBLISHED');
                                    })
                                    ->with([
                                        'movie:id,title,poster_url,duration_minutes,age_rating',
                                        'seatPrices',
                                    ])
                                    ->orderBy('start_time');
                            },
                        ])
                        ->orderBy('name');
                },
            ])
            ->findOrFail($cinema);

        return response()->json([
            'message' => 'Cinema details retrieved successfully.',
            'data' => $cinema,
        ]);
    }
}
