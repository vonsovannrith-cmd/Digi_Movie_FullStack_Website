<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tmdb_id' => $this->tmdb_id,

            'title' => $this->title,
            'description' => $this->description,
            'duration_minutes' => $this->duration_minutes,

            'language' => $this->language,
            'original_language' => $this->original_language,
            'age_rating' => $this->age_rating,

            'poster_url' => $this->poster_url,
            'backdrop_url' => $this->backdrop_url,
            'trailer_url' => $this->trailer_url,

            'release_date' => $this->release_date?->format('Y-m-d'),
            'vote_average' => $this->vote_average,
            'vote_count' => $this->vote_count,

            'status' => $this->status,

            'created_by' => $this->created_by,

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
