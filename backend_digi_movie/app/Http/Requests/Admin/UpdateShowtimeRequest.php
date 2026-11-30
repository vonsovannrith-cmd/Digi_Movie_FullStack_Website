<?php

namespace App\Http\Requests\Admin;

use App\Models\Showtime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Carbon\Carbon;

class UpdateShowtimeRequest extends FormRequest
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
                'sometimes',
                'integer',
                'exists:movies,id',
            ],

            'cinema_id' => [
                'sometimes',
                'integer',
                'exists:cinemas,id',
            ],

            'hall_id' => [
                'sometimes',
                'integer',
                'exists:halls,id',
            ],

            'start_time' => [
                'sometimes',
                'date',
            ],

            'end_time' => [
                'sometimes',
                'date',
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
                'sometimes',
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            $showtime = $this->route('showtime');

            if (!$showtime instanceof Showtime) {
                return;
            }

            if (
                $validator->errors()->has('start_time') ||
                $validator->errors()->has('end_time')
            ) {
                return;
            }

            $startTime = $this->input(
                'start_time',
                $showtime->start_time
            );

            $endTime = $this->input(
                'end_time',
                $showtime->end_time
            );

            if (
                Carbon::parse($endTime)
                    ->lessThanOrEqualTo(Carbon::parse($startTime))
            ) {
                $validator->errors()->add(
                    'end_time',
                    'The end time must be after the start time.'
                );
            }
        });
    }
}