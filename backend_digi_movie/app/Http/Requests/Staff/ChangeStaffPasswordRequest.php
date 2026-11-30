<?php

namespace App\Http\Requests\Staff;

use Illuminate\Foundation\Http\FormRequest;

class ChangeStaffPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'STAFF'
            && $this->user()?->status === 'ACTIVE';
    }

    public function rules(): array
    {
        return [
            'current_password' => [
                'required',
                'string',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' =>
                'Current password is required.',

            'password.required' =>
                'New password is required.',

            'password.min' =>
                'New password must contain at least 8 characters.',

            'password.confirmed' =>
                'Password confirmation does not match.',

            'password.different' =>
                'New password must be different from current password.',
        ];
    }
}
