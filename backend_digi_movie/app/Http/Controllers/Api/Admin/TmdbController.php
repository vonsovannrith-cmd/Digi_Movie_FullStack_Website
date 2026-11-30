<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\TmdbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Http\Requests\Admin\ImportMovieRequest;
use App\Services\TmdbImportService;
use App\Services\TmdbSyncService;

class TmdbController extends Controller
{
    public function search(
        Request $request,
        TmdbService $tmdbService
    ): JsonResponse {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ]);

        try {
            $response = $tmdbService->searchMovies(
                $validated['query'],
                $validated['page'] ?? 1
            );

            $movies = collect($response['results'] ?? [])
                ->map(function (array $movie) use ($tmdbService) {
                    return [
                        'tmdb_id' => $movie['id'] ?? null,
                        'title' => $movie['title'] ?? null,
                        'description' => $movie['overview'] ?? null,
                        'release_date' => $movie['release_date'] ?? null,
                        'original_language' => $movie['original_language'] ?? null,
                        'vote_average' => $movie['vote_average'] ?? 0,
                        'vote_count' => $movie['vote_count'] ?? 0,
                        'poster_url' => $tmdbService->getPosterUrl(
                            $movie['poster_path'] ?? null
                        ),
                        'backdrop_url' => $tmdbService->getBackdropUrl(
                            $movie['backdrop_path'] ?? null
                        ),
                    ];
                })
                ->values();

            return response()->json([
                'message' => 'TMDB movies retrieved successfully.',
                'data' => $movies,
                'pagination' => [
                    'page' => $response['page'] ?? 1,
                    'total_results' => $response['total_results'] ?? 0,
                    'total_pages' => $response['total_pages'] ?? 0,
                ],
            ]);

        } catch (ConnectionException $exception) {
            return response()->json([
                'message' => 'Unable to connect to TMDB. Please try again later.',
            ], 503);

        } catch (RequestException $exception) {
            Log::warning('TMDB search request failed.', [
                'status' => $exception->response?->status(),
            ]);

            return response()->json([
                'message' => 'TMDB could not process the search request.',
            ], 502);

        } catch (\Throwable $exception) {
            Log::error('TMDB search failed.', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'An unexpected error occurred while searching TMDB.',
            ], 500);
        }
    }


    public function details(
        int $tmdbId,
        TmdbService $tmdbService
    ): JsonResponse {
        try {
            $movie = $tmdbService->getMovieDetails($tmdbId);

            $videos = collect($movie['videos']['results'] ?? []);

            // Prefer an official YouTube trailer.
            $trailer = $videos->first(function ($video) {
                return ($video['site'] ?? null) === 'YouTube'
                    && ($video['type'] ?? null) === 'Trailer'
                    && ($video['official'] ?? false) === true;
            });

            // Fallback to any YouTube trailer.
            $trailer ??= $videos->first(function ($video) {
                return ($video['site'] ?? null) === 'YouTube'
                    && ($video['type'] ?? null) === 'Trailer';
            });

            $cast = collect($movie['credits']['cast'] ?? [])
                ->take(10)
                ->map(fn ($person) => [
                    'name' => $person['name'] ?? null,
                    'character' => $person['character'] ?? null,
                    'profile_url' => $person['profile_path']
                        ? 'https://image.tmdb.org/t/p/w185'
                            . $person['profile_path']
                        : null,
                ])
                ->values();

            return response()->json([
                'message' => 'TMDB movie details retrieved successfully.',
                'data' => [
                    'tmdb_id' => $movie['id'],
                    'title' => $movie['title'],
                    'description' => $movie['overview'] ?? null,
                    'duration_minutes' => $movie['runtime'] ?? null,
                    'original_language' => $movie['original_language'] ?? null,
                    'release_date' => $movie['release_date'] ?? null,
                    'vote_average' => $movie['vote_average'] ?? 0,
                    'vote_count' => $movie['vote_count'] ?? 0,

                    'poster_url' => $tmdbService->getPosterUrl(
                        $movie['poster_path'] ?? null
                    ),

                    'backdrop_url' => $tmdbService->getBackdropUrl(
                        $movie['backdrop_path'] ?? null
                    ),

                    'genres' => collect($movie['genres'] ?? [])
                        ->map(fn ($genre) => [
                            'id' => $genre['id'],
                            'name' => $genre['name'],
                        ])
                        ->values(),

                    'trailer' => $trailer ? [
                        'name' => $trailer['name'] ?? null,
                        'site' => $trailer['site'] ?? null,
                        'key' => $trailer['key'] ?? null,
                        'url' => 'https://www.youtube.com/watch?v='
                            . $trailer['key'],
                    ] : null,

                    'cast' => $cast,
                ],
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return response()->json([
                'message' => 'Unable to connect to TMDB.',
            ], 503);

        } catch (\Illuminate\Http\Client\RequestException $exception) {
            $status = $exception->response?->status();

            return response()->json([
                'message' => $status === 404
                    ? 'Movie not found on TMDB.'
                    : 'TMDB could not process the request.',
            ], $status === 404 ? 404 : 502);
        }
    }


    public function import(
        ImportMovieRequest $request,
        TmdbImportService $importService
    ): JsonResponse {

        try {
            $data = $request->validated();

            $movie = $importService->import(
                tmdbId: $data['tmdb_id'],
                adminId: $request->user()->id,
                durationMinutes: $data['duration_minutes'] ?? null,
                status: $data['status'] ?? 'DRAFT'
            );

            return response()->json([
                'message' => 'Movie imported successfully.',
                'data' => new \App\Http\Resources\MovieResource($movie),
            ], 201);

        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return response()->json([
                'message' => 'Unable to connect to TMDB.',
            ], 503);

        } catch (\Illuminate\Http\Client\RequestException $exception) {
            return response()->json([
                'message' => 'Unable to retrieve movie details from TMDB.',
            ], 502);

        }
    }


    public function sync(
        int $tmdbId,
        TmdbSyncService $syncService
    ): JsonResponse {
        try {
            $movie = $syncService->sync($tmdbId);

            return response()->json([
                'message' => 'Movie synchronized successfully.',
                'data' => new \App\Http\Resources\MovieResource($movie),
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            return response()->json([
                'message' => 'Unable to connect to TMDB.',
            ], 503);

        } catch (\Illuminate\Http\Client\RequestException $exception) {
            return response()->json([
                'message' => 'Unable to retrieve movie details from TMDB.',
            ], 502);
        }
    }

}
