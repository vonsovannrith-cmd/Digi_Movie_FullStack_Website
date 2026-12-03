<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSeatHoldRequest extends FormRequest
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

    public function messages(): array
    {
        return [
            'showtime_id.required' => 'Please select a showtime.',
            'showtime_id.exists' => 'The selected showtime does not exist.',
            'seat_ids.required' => 'Please select at least one seat.',
            'seat_ids.min' => 'Please select at least one seat.',
            'seat_ids.max' => 'You can select up to 10 seats at a time.',
            'seat_ids.*.distinct' => 'Duplicate seat selection is not allowed.',
            'seat_ids.*.exists' => 'One or more selected seats do not exist.',
        ];
    }
}