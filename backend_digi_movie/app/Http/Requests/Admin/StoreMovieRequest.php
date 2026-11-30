<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN'
            && $this->user()?->status === 'ACTIVE';
    }

    public function rules(): array
    {
        return [
            'tmdb_id' => [
                'nullable',
                'integer',
                'min:1',
                'unique:movies,tmdb_id',
            ],

            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:65535'],

            'language' => ['nullable', 'string', 'max:50'],
            'original_language' => ['nullable', 'string', 'max:10'],
            'age_rating' => ['nullable', 'string', 'max:20'],

            'poster_url' => ['nullable', 'url', 'max:255'],
            'backdrop_url' => ['nullable', 'url', 'max:255'],
            'trailer_url' => ['nullable', 'url', 'max:255'],

            'release_date' => ['nullable', 'date'],
            'vote_average' => ['nullable', 'numeric', 'between:0,10'],
            'vote_count' => ['nullable', 'integer', 'min:0'],

            'status' => [
                'sometimes',
                Rule::in(['DRAFT', 'PUBLISHED', 'ARCHIVED']),
            ],
        ];
    }
}
