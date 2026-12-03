<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VerifyPaymentRequest;
use App\Services\PaymentService;
use App\Services\PaymentVerificationService;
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

    public function verify(
        VerifyPaymentRequest $request,
        PaymentVerificationService $verificationService
    ): JsonResponse {
        $result = $verificationService->verify(
            (int) $request->user()->id,
            (int) $request->validated('payment_id'),
            $request->validated('khqr_md5')
        );

        return response()->json([
            'message' => 'Payment verified successfully.',
            'data' => [
                'payment' => [
                    'id' => $result['payment']->id,
                    'booking_id' => $result['payment']->booking_id,
                    'amount' => $result['payment']->amount,
                    'currency' => $result['payment']->currency,
                    'status' => $result['payment']->status,
                    'paid_at' => $result['payment']->paid_at,
                ],
                'tickets' => $result['tickets'],
            ],
        ]);
    }
}