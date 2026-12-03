<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'CUSTOMER'
            && $this->user()?->status === 'ACTIVE';
    }

    public function rules(): array
    {
        return [
            'payment_id' => [
                'required',
                'integer',
                'exists:payments,id',
            ],

            'khqr_md5' => [
                'required',
                'string',
                'regex:/^[a-fA-F0-9]{32}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_id.required' => 'Payment ID is required.',
            'payment_id.exists' => 'The selected payment does not exist.',
            'khqr_md5.required' => 'KHQR MD5 is required.',
            'khqr_md5.regex' => 'Invalid KHQR MD5 format.',
        ];
    }
}
