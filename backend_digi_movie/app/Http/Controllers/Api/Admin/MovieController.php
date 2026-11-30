<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMovieRequest;
use App\Http\Resources\MovieResource;
use App\Models\Movie;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    /**
     * Display all movies.
     */
    public function index(Request $request)
    {
        $movies = Movie::query()
            ->latest()
            ->paginate(10);

        return MovieResource::collection($movies);
    }

    /**
     * Store a newly created movie.
     */
    public function store(StoreMovieRequest $request): JsonResponse
    {
        $data = $request->validated();

        $data['created_by'] = $request->user()->id;

        $data['vote_average'] ??= 0;
        $data['vote_count'] ??= 0;
        $data['status'] ??= 'DRAFT';

        $movie = Movie::create($data);

        return (new MovieResource($movie))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display a specific movie.
     */
    public function show(Movie $movie): MovieResource
    {
        return new MovieResource($movie);
    }

    /**
     * Update an existing movie.
     */
    public function update(Request $request, Movie $movie): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
            'language' => ['sometimes', 'nullable', 'string', 'max:50'],
            'original_language' => ['sometimes', 'nullable', 'string', 'max:10'],
            'age_rating' => ['sometimes', 'nullable', 'string', 'max:20'],
            'poster_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'backdrop_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'trailer_url' => ['sometimes', 'nullable', 'url', 'max:255'],
            'release_date' => ['sometimes', 'nullable', 'date'],
            'vote_average' => ['sometimes', 'numeric', 'between:0,10'],
            'vote_count' => ['sometimes', 'integer', 'min:0'],
            'status' => ['sometimes', 'in:DRAFT,PUBLISHED,ARCHIVED'],
        ]);

        $movie->update($data);

        return (new MovieResource($movie->fresh()))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Delete a movie.
     */
    public function destroy(Movie $movie): JsonResponse
    {
        $movie->delete();

        return response()->json([
            'message' => 'Movie deleted successfully.',
        ], 200);
    }
}
