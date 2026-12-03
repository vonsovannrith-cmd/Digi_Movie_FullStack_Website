<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReleaseSeatHoldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'showtime_id' => [
                'required',
                'integer',
                'exists:showtimes,id',
            ],

            'seat_ids' => [
                'required',
                'array',
                'min:1',
                'max:10',
            ],

            'seat_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:seats,id',
            ],
        ];
    }
}