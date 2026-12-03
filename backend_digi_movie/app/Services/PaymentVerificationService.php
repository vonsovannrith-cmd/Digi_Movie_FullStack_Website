<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Exceptions\BakongUnavailableException;

class PaymentVerificationService
{
    public function __construct(
        private BakongService $bakongService,
        private TicketGenerationService $ticketGenerationService
    ) {}

    public function verify(
        int $userId,
        int $paymentId,
        string $md5
    ): array {
        // 1. Validate MD5 format.
        if (!preg_match('/^[a-fA-F0-9]{32}$/', $md5)) {
            throw ValidationException::withMessages([
                'khqr_md5' => 'Invalid KHQR MD5 format.',
            ]);
        }

        // 2. Check merchant configuration.
        $merchantAccount = config('services.bakong.merchant_account');

        if (empty($merchantAccount)) {
            throw new BakongUnavailableException(
                'Bakong merchant account is not configured.'
            );
        }

        // 3. Check payment ownership and status before calling Bakong.
        $payment = Payment::with('booking')
            ->findOrFail($paymentId);

        if ($payment->booking->customer_id !== $userId) {
            throw ValidationException::withMessages([
                'payment_id' => 'You cannot verify this payment.',
            ]);
        }

        if ($payment->status !== 'PENDING') {
            throw ValidationException::withMessages([
                'payment_id' => 'This payment is not pending.',
            ]);
        }

        if (
            $payment->expires_at === null ||
            $payment->expires_at->isPast()
        ) {
            throw ValidationException::withMessages([
                'payment_id' => 'This payment has expired.',
            ]);
        }

        if (
            $payment->khqr_md5 !== null &&
            strtolower($payment->khqr_md5) !== strtolower($md5)
        ) {
            throw ValidationException::withMessages([
                'khqr_md5' => 'This payment is linked to another KHQR.',
            ]);
        }

        // 4. Ask Bakong to verify the transaction.
        // Do not hold a database transaction while calling the external API.
        $result = $this->bakongService->checkTransactionByMd5($md5);

        if (
            !isset($result['responseCode']) ||
            (int) $result['responseCode'] !== 0 ||
            !is_array($result['data'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'payment' => 'Bakong has not confirmed this transaction.',
            ]);
        }

        $transaction = $result['data'];

        // 5. Validate the transaction details.
        $transactionHash = $transaction['hash'] ?? null;
        $toAccountId = $transaction['toAccountId'] ?? null;
        $currency = strtoupper((string) ($transaction['currency'] ?? ''));
        $amount = $transaction['amount'] ?? null;

        if (empty($transactionHash)) {
            throw ValidationException::withMessages([
                'payment' => 'Bakong transaction hash is missing.',
            ]);
        }

        if ((string) $toAccountId !== (string) $merchantAccount) {
            throw ValidationException::withMessages([
                'payment' => 'The payment recipient does not match.',
            ]);
        }

        if ($currency !== strtoupper($payment->currency)) {
            throw ValidationException::withMessages([
                'payment' => 'The payment currency does not match.',
            ]);
        }

        if (
            !is_numeric($amount) ||
            $this->toMinorUnits($amount) !==
            $this->toMinorUnits($payment->amount)
        ) {
            throw ValidationException::withMessages([
                'payment' => 'The payment amount does not match.',
            ]);
        }

        // 6. Confirm payment inside a database transaction.
        $confirmedPayment = DB::transaction(function () use (
            $userId,
            $paymentId,
            $md5,
            $transactionHash
        ) {
            $lockedPayment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($paymentId);

            $booking = $lockedPayment->booking()
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->customer_id !== $userId) {
                throw ValidationException::withMessages([
                    'payment_id' => 'You cannot verify this payment.',
                ]);
            }

            if ($lockedPayment->status !== 'PENDING') {
                throw ValidationException::withMessages([
                    'payment_id' => 'This payment is no longer pending.',
                ]);
            }

            if (
                $lockedPayment->expires_at === null ||
                $lockedPayment->expires_at->isPast() ||
                $booking->status !== 'PENDING' ||
                $booking->expires_at === null ||
                $booking->expires_at->isPast()
            ) {
                throw ValidationException::withMessages([
                    'payment_id' => 'The payment or booking has expired.',
                ]);
            }

            if (
                $lockedPayment->khqr_md5 !== null &&
                strtolower($lockedPayment->khqr_md5) !== strtolower($md5)
            ) {
                throw ValidationException::withMessages([
                    'khqr_md5' => 'This payment is linked to another KHQR.',
                ]);
            }

            $duplicateTransaction = Payment::query()
                ->where('transaction_reference', $transactionHash)
                ->where('id', '!=', $lockedPayment->id)
                ->exists();

            if ($duplicateTransaction) {
                throw ValidationException::withMessages([
                    'payment' => 'This Bakong transaction has already been used.',
                ]);
            }

            $bookingSeats = $booking->bookingSeats()
                ->lockForUpdate()
                ->get();

            if (
                $bookingSeats->isEmpty() ||
                $bookingSeats->contains(
                    fn ($seat) => $seat->status !== 'RESERVED'
                )
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'The booking seats are not available for confirmation.',
                ]);
            }

            $lockedPayment->update([
                'khqr_md5' => strtolower($md5),
                'transaction_reference' => $transactionHash,
                'status' => 'PAID',
                'paid_at' => now(),
            ]);

            $booking->update([
                'status' => 'CONFIRMED',
                'paid_at' => now(),
            ]);

            $booking->bookingSeats()->update([
                'status' => 'CONFIRMED',
            ]);

            return $lockedPayment->fresh();
        }, 3);

        // 7. Generate one ticket for each confirmed booking seat.
        $tickets = $this->ticketGenerationService
            ->generateForBooking($confirmedPayment->booking_id);

        return [
            'payment' => $confirmedPayment,
            'tickets' => $tickets,
        ];
    }

    private function toMinorUnits(string|int|float $amount): int
    {
        $value = (string) $amount;

        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw ValidationException::withMessages([
                'payment' => 'Invalid transaction amount.',
            ]);
        }

        [$whole, $decimal] = array_pad(
            explode('.', $value, 2),
            2,
            '0'
        );

        return ((int) $whole * 100)
            + (int) str_pad($decimal, 2, '0');
    }
}