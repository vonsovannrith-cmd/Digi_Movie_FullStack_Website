<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BakongService
{
    /**
     * Check a dynamic KHQR payment using its MD5 hash.
     */
    public function checkTransactionByMd5(string $md5): array
    {
        $baseUrl = config('services.bakong.base_url');
        $token = config('services.bakong.api_token');

        if (empty($baseUrl) || empty($token)) {
            throw new RuntimeException(
                'Bakong API configuration is missing.'
            );
        }

        if (!preg_match('/^[a-fA-F0-9]{32}$/', $md5)) {
            throw new RuntimeException(
                'Invalid KHQR MD5 hash.'
            );
        }

        $response = Http::acceptJson()
            ->withToken($token)
            ->timeout(15)
            ->post(
                rtrim($baseUrl, '/') . '/v1/check_transaction_by_md5',
                ['md5' => $md5]
            );

        $response->throw();

        return $response->json();
    }
}