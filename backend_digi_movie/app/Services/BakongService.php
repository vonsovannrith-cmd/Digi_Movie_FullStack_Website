<?php

namespace App\Services;

use App\Exceptions\BakongUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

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
            throw new BakongUnavailableException(
                'Bakong API configuration is missing.'
            );
        }

        if (!preg_match('/^[a-fA-F0-9]{32}$/', $md5)) {
            throw new BakongUnavailableException(
                'Invalid KHQR MD5 hash.'
            );
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout(15)
                ->post(
                    rtrim($baseUrl, '/') . '/v1/check_transaction_by_md5',
                    ['md5' => $md5]
                );

            $response->throw();

            $result = $response->json();

            if (!is_array($result)) {
                throw new BakongUnavailableException(
                    'Invalid response from Bakong.'
                );
            }

            return $result;

        } catch (ConnectionException | RequestException $exception) {
            report($exception);

            throw new BakongUnavailableException(
                'Unable to communicate with Bakong payment service.'
            );
        }
    }
}