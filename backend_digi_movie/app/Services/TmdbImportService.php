<?php

namespace App\Services;

use App\Models\Movie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TmdbImportService
{
    public function __construct(
        private TmdbService $tmdbService
    ) {
    }

    public function import(
        int $tmdbId,
        int $adminId,
        ?int $durationMinutes = null,
        string $status = 'DRAFT'
    ): Movie {

        $details = $this->tmdbService->getMovieDetails($tmdbId);

        // Prevent importing a movie without a valid runtime.
        $runtime = $durationMinutes
            ?? ($details['runtime'] ?? null);

        if (!$runtime || $runtime < 1) {
            throw ValidationException::withMessages([
                'duration_minutes' => [
                    'Movie runtime is unavailable from TMDB. Please provide duration_minutes manually.',
                ],
            ]);
        }

        // Protect against duplicate imports.
        $existingMovie = Movie::where('tmdb_id', $tmdbId)
            ->first();

        if ($existingMovie) {
            throw ValidationException::withMessages([
                'tmdb_id' => [
                    'This movie has already been imported.',
                ],
            ]);
        }

        return DB::transaction(function () use (
            $details,
            $tmdbId,
            $adminId,
            $runtime,
            $status
        ) {
            return Movie::create([
                'tmdb_id' => $tmdbId,
                'title' => $details['title'],
                'description' => $details['overview'] ?? null,
                'duration_minutes' => $runtime,
                'language' => null,
                'original_language' => $details['original_language'] ?? null,
                'age_rating' => null,

                'poster_url' => $this->tmdbService->getPosterUrl(
                    $details['poster_path'] ?? null
                ),

                'backdrop_url' => $this->tmdbService->getBackdropUrl(
                    $details['backdrop_path'] ?? null
                ),

                'trailer_url' => null,
                'release_date' => !empty($details['release_date'])
                    ? $details['release_date']
                    : null,

                'vote_average' => $details['vote_average'] ?? 0,
                'vote_count' => $details['vote_count'] ?? 0,
                'status' => $status,
                'created_by' => $adminId,
            ]);
        });
    }
}
