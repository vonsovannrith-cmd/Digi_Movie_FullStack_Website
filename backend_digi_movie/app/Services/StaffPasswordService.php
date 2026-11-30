<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffPasswordService
{
    public function change(User $staff, array $data): void
    {
        // Verify current password
        if (!Hash::check(
            $data['current_password'],
            $staff->password
        )) {
            throw ValidationException::withMessages([
                'current_password' => [
                    'Current password is incorrect.',
                ],
            ]);
        }

        DB::transaction(function () use ($staff, $data) {

            // Update password and account status
            $staff->update([
                'password' => Hash::make($data['password']),
                'must_change_password' => false,
            ]);

            // Revoke all existing Sanctum tokens
            $staff->tokens()->delete();
        });
    }
}
