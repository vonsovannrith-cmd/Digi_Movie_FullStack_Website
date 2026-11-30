<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StaffService
{
    public function __construct(
        private TemporaryPasswordService $passwordService
    ) {}

    /**
     * Create a staff account and assign cinema branches.
     */
    public function create(array $data): array
    {
        return DB::transaction(function () use ($data) {

            // 1. Generate temporary password
            $temporaryPassword = $this->passwordService->generate();

            // 2. Create staff account
            $staff = User::create([
                'full_name' => $data['full_name'],
                'email' => strtolower($data['email']),
                'phone' => $data['phone'] ?? null,

                'password' => Hash::make($temporaryPassword),

                'role' => 'STAFF',
                'status' => 'ACTIVE',

                'is_super_admin' => false,
                'must_change_password' => true,
            ]);

            // 3. Assign cinema branches
            $staff->cinemas()->sync($data['cinema_ids']);

            // 4. Return staff and temporary password
            return [
                'staff' => $staff->fresh()->load('cinemas'),
                'temporary_password' => $temporaryPassword,
            ];
        });
    }
}
