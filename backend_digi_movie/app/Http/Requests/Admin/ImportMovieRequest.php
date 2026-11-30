<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportMovieRequest extends FormRequest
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
                'required',
                'integer',
                'min:1',
            ],

            // Admin can provide runtime when TMDB has no runtime.
            'duration_minutes' => [
                'nullable',
                'integer',
                'min:1',
                'max:65535',
            ],

            'status' => [
                'sometimes',
                'in:DRAFT,PUBLISHED,ARCHIVED',
            ],
        ];
    }
}
