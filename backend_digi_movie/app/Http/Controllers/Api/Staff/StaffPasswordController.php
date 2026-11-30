<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ChangeStaffPasswordRequest;
use App\Services\StaffPasswordService;
use Illuminate\Http\JsonResponse;

class StaffPasswordController extends Controller
{
    public function update(
        ChangeStaffPasswordRequest $request,
        StaffPasswordService $passwordService
    ): JsonResponse {

        $passwordService->change(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Password changed successfully. Please login again.',
            'must_change_password' => false,
            'requires_login' => true,
        ]);
    }
}
