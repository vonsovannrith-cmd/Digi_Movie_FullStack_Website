<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShowtimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN'
            && $this->user()?->status === 'ACTIVE';
    }

    public function rules(): array
    {
        return [
            'movie_id' => [
                'required',
                'integer',
                'exists:movies,id',
            ],

            'cinema_id' => [
                'required',
                'integer',
                'exists:cinemas,id',
            ],

            'hall_id' => [
                'required',
                'integer',
                'exists:halls,id',
            ],

            'start_time' => [
                'required',
                'date',
            ],

            'end_time' => [
                'required',
                'date',
                'after:start_time',
            ],

            'status' => [
                'sometimes',
                Rule::in([
                    'SCHEDULED',
                    'CANCELLED',
                    'COMPLETED',
                ]),
            ],

            'seat_prices' => [
                'required',
                'array',
                'min:1',
            ],

            'seat_prices.*.seat_type' => [
                'required',
                'distinct',
                Rule::in([
                    'STANDARD',
                    'VIP',
                    'COUPLE',
                ]),
            ],

            'seat_prices.*.price' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],

            'seat_prices.*.currency' => [
                'sometimes',
                Rule::in(['USD', 'KHR']),
            ],
        ];
    }
}