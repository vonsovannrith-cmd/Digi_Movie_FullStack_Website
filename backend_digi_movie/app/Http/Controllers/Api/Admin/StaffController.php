<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateStaffRequest;
use App\Http\Resources\Auth\UserResource;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;

class StaffController extends Controller
{
    /**
     * Create a new staff account.
     */
    public function store(
        CreateStaffRequest $request,
        StaffService $staffService
    ): JsonResponse {
        // 1. Validate request data
        $validated = $request->validated();

        // 2. Create staff account
        $result = $staffService->create($validated);

        // 3. Return API response
        return response()->json([
            'message' => 'Staff account created successfully.',

            'data' => [
                'staff' => new UserResource($result['staff']),

                'assigned_cinemas' => $result['staff']->cinemas
                    ->map(fn ($cinema) => [
                        'id' => $cinema->id,
                        'branch_code' => $cinema->branch_code,
                        'name' => $cinema->name,
                    ])
                    ->values(),

                'temporary_password' => $result['temporary_password'],
                'must_change_password' => true,
            ],
        ], 201);
    }
}
