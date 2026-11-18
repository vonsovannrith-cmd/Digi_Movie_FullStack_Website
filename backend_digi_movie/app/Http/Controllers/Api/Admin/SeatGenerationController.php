<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GenerateSeatsRequest;
use App\Models\Hall;
use App\Services\SeatGenerationService;
use Illuminate\Http\JsonResponse;

class SeatGenerationController extends Controller
{
    public function store(
        GenerateSeatsRequest $request,
        Hall $hall,
        SeatGenerationService $service
    ): JsonResponse {
        $result = $service->generate(
            $hall,
            $request->integer('rows'),
            $request->integer('seats_per_row'),
            $request->string('seat_type')->toString()
        );

        return response()->json([
            'message' => 'Seats generated successfully.',
            'data' => $result,
        ], 201);
    }
}
