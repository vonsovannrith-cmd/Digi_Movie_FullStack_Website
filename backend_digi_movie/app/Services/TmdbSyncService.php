<?php

namespace App\Services;

use App\Models\Movie;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TmdbSyncService
{
    public function __construct(
        private TmdbService $tmdbService
    ) {
    }

    public function sync(int $tmdbId): Movie
    {
        // Retrieve latest metadata from TMDB.
        $details = $this->tmdbService
            ->getMovieDetails($tmdbId);

        // Only synchronize movies already imported.
        $movie = Movie::where('tmdb_id', $tmdbId)->first();

        if (!$movie) {
            throw ValidationException::withMessages([
                'tmdb_id' => [
                    'This movie has not been imported yet.',
                ],
            ]);
        }

        // Find an official YouTube trailer.
        $videos = collect(
            $details['videos']['results'] ?? []
        );

        $trailer = $videos->first(function ($video) {
            return ($video['site'] ?? null) === 'YouTube'
                && ($video['type'] ?? null) === 'Trailer'
                && ($video['official'] ?? false) === true;
        });

        if (!$trailer) {
            $trailer = $videos->first(function ($video) {
                return ($video['site'] ?? null) === 'YouTube'
                    && ($video['type'] ?? null) === 'Trailer';
            });
        }

        return DB::transaction(function () use (
            $movie,
            $details,
            $trailer
        ) {
            $movie = Movie::whereKey($movie->id)
                ->lockForUpdate()
                ->firstOrFail();

            $updateData = [
                'title' => $details['title'],
                'description' => $details['overview'] ?? null,
                'original_language' =>
                    $details['original_language'] ?? null,

                'poster_url' => $this->tmdbService
                    ->getPosterUrl($details['poster_path'] ?? null),

                'backdrop_url' => $this->tmdbService
                    ->getBackdropUrl($details['backdrop_path'] ?? null),

                'release_date' => !empty($details['release_date'])
                    ? $details['release_date']
                    : null,

                'vote_average' => $details['vote_average'] ?? 0,
                'vote_count' => $details['vote_count'] ?? 0,

                'trailer_url' => $trailer
                    ? 'https://www.youtube.com/watch?v='
                        . $trailer['key']
                    : null,
            ];

            // Do not overwrite manually entered runtime
            // when TMDB does not provide a valid runtime.
            if (!empty($details['runtime'])
                && $details['runtime'] > 0) {
                $updateData['duration_minutes'] =
                    $details['runtime'];
            }

            $movie->update($updateData);

            return $movie->fresh();
        });
    }
}
