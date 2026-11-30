<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicMovieController extends Controller
{
    /**
     * Display published movies for customers.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(
            max($request->integer('per_page', 12), 1),
            30
        );

        $movies = Movie::query()
            ->where('status', 'PUBLISHED')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = trim($request->input('q'));

                $query->where(function ($subQuery) use ($keyword) {
                    $subQuery
                        ->where('title', 'ILIKE', "%{$keyword}%")
                        ->orWhere('description', 'ILIKE', "%{$keyword}%");
                });
            })
            ->orderByDesc('release_date')
            ->orderByDesc('id')
            ->paginate($perPage);

        return response()->json([
            'message' => 'Published movies retrieved successfully.',
            'data' => $movies,
        ]);
    }

    /**
     * Display one published movie and its upcoming showtimes.
     */
    public function show(int $movie): JsonResponse
    {
        $movie = Movie::query()
            ->where('status', 'PUBLISHED')
            ->with([
                'showtimes' => function ($query) {
                    $query
                        ->where('status', 'SCHEDULED')
                        ->where('start_time', '>=', now())
                        ->whereHas('cinema', function ($cinemaQuery) {
                            $cinemaQuery->where('status', 'ACTIVE');
                        })
                        ->with([
                            'cinema:id,branch_code,name,address,city,province,country',
                            'hall:id,cinema_id,name',
                            'seatPrices',
                        ])
                        ->orderBy('start_time');
                },
            ])
            ->findOrFail($movie);

        return response()->json([
            'message' => 'Movie details retrieved successfully.',
            'data' => $movie,
        ]);
    }
}
