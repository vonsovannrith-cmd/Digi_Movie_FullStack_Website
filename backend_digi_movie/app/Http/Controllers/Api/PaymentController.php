<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function store(
        StorePaymentRequest $request,
        PaymentService $paymentService
    ): JsonResponse {
        $payment = $paymentService->createPayment(
            (int) $request->user()->id,
            (int) $request->validated('booking_id')
        );

        return response()->json([
            'message' => 'Payment initialized successfully.',
            'data' => [
                'id' => $payment->id,
                'booking_id' => $payment->booking_id,
                'provider' => $payment->provider,
                'amount' => $payment->amount,
                'currency' => $payment->currency,
                'status' => $payment->status,
                'expires_at' => $payment->expires_at,
            ],
        ]);
    }
}
