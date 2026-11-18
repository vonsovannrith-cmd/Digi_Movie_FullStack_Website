<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateStaffRequest extends FormRequest
{
    /**
     * Check whether the current user can create staff.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'ADMIN'
            && $this->user()?->status === 'ACTIVE';
    }

    /**
     * Validation rules.
     */
    public function rules(): array
    {
        return [
            'full_name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                'unique:users,email',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'phone'),
            ],

            'cinema_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'cinema_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('cinemas', 'id')
                    ->where('status', 'ACTIVE')
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'full_name.required' =>
                'Staff full name is required.',

            'email.required' =>
                'Staff email is required.',

            'email.unique' =>
                'This email is already registered.',

            'phone.unique' =>
                'This phone number is already registered.',

            'cinema_ids.required' =>
                'At least one cinema branch must be selected.',

            'cinema_ids.*.exists' =>
                'One or more selected cinema branches are invalid or inactive.',

            'cinema_ids.*.distinct' =>
                'Duplicate cinema IDs are not allowed.',
        ];
    }
}
