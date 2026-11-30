<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class TmdbService
{
    /**
     * Create a configured TMDB HTTP client.
     */
    private function client(): PendingRequest
    {
        $token = config('tmdb.access_token');

        if (empty($token)) {
            throw new \RuntimeException(
                'TMDB access token is not configured.'
            );
        }

        return Http::withToken($token)
            ->acceptJson()
            ->timeout(config('tmdb.timeout', 15))
            ->baseUrl(config('tmdb.base_url'));
    }

    /**
     * Search movies by title.
     */
    public function searchMovies(
        string $query,
        int $page = 1
    ): array {
        return $this->client()
            ->get('/search/movie', [
                'query' => $query,
                'language' => config('tmdb.language'),
                'page' => $page,
                'include_adult' => false,
            ])
            ->throw()
            ->json();
    }

    /**
     * Get movie details by TMDB ID.
     */
    public function getMovieDetails(int $tmdbId): array
    {
        return $this->client()
            ->get("/movie/{$tmdbId}", [
                'language' => config('tmdb.language'),
                'append_to_response' => 'videos,credits',
            ])
            ->throw()
            ->json();
    }

    /**
     * Generate poster image URL.
     */
    public function getPosterUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return config('tmdb.image_base_url')
            . '/w500'
            . $path;
    }

    /**
     * Generate backdrop image URL.
     */
    public function getBackdropUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        return config('tmdb.image_base_url')
            . '/w1280'
            . $path;
    }
}
