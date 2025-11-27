<?php

namespace App\Services\Bakong;

use Carbon\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use KHQR\BakongKHQR;
use KHQR\Helpers\KHQRData;
use KHQR\Models\IndividualInfo;
use RuntimeException;
use SimpleSoftwareIO\QrCode\Generator;

class BakongService
{
    /**
     * Generate a KHQR payload and PNG data URI for the given transaction.
     *
     * @return array{payload: string, md5: string, data_uri: string, expires_at?: int}
     */
    public function generate(string $transactionId, float $amount, ?int $expirationTimestamp = null): array
    {
        $this->assertEnabled();

        $isDynamic = $amount > 0;

        $expirationTimestampMs = null;
        $expirationCarbon = null;

        if ($isDynamic) {
            if ($expirationTimestamp === null) {
                $defaultMinutes = (int) Config::get('bakong.dynamic_expiration_minutes', 30);
                $expirationCarbon = Carbon::now()->addMinutes(max($defaultMinutes, 1));
            } else {
                $expirationCarbon = Carbon::createFromTimestamp($expirationTimestamp);
            }

            if ($expirationCarbon->lessThanOrEqualTo(Carbon::now())) {
                throw new RuntimeException('Expiration timestamp must be in the future for dynamic KHQR.');
            }

            $expirationTimestampMs = (string) $expirationCarbon->getTimestampMs();
        } else {
            $expirationTimestamp = null;
        }

        $individual = new IndividualInfo(
            bakongAccountID: Config::get('bakong.bank_account'),
            merchantName: Config::get('bakong.merchant_name'),
            merchantCity: Config::get('bakong.merchant_city'),
            currency: $this->resolveCurrency(),
            amount: $amount,
            billNumber: $transactionId,
            purposeOfTransaction: Config::get('bakong.purpose', 'Order Payment'),
            expirationTimestamp: $expirationTimestampMs
        );

        $response = BakongKHQR::generateIndividual($individual);

        if (($response->status['code'] ?? 1) !== 0 || empty($response->data['qr'])) {
            $message = $response->status['message'] ?? 'Unknown error';
            throw new RuntimeException("Failed to generate KHQR payload: {$message}");
        }

        $payload = $response->data['qr'];
        $md5 = $response->data['md5'] ?? md5($payload);

        $result = [
            'payload' => $payload,
            'md5' => $md5,
            'data_uri' => $this->payloadToDataUri($payload),
        ];

        if ($isDynamic && $expirationTimestampMs !== null && $expirationCarbon !== null) {
            $result['expires_at'] = $expirationCarbon->timestamp;
        }

        return $result;
    }

    /**
     * Convert a KHQR payload to a PNG data URI.
     */
    public function payloadToDataUri(string $payload, int $size = 320): string
    {
        $qr = new Generator();

        $svg = $qr->format('svg')
            ->size($size)
            ->margin(1)
            ->errorCorrection('H')
            ->generate($payload);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Check the transaction status with Bakong by MD5 hash.
     *
     * @return array{paid: bool, raw: array|null, diagnostic?: array}
     */
    public function check(string $md5): array
    {
        $this->assertEnabled();

        $token = Config::get('bakong.dev_token');
        if (empty($token)) {
            throw new RuntimeException('Bakong developer token is not configured.');
        }

        $url = $this->resolveBaseUrl() . '/check_transaction_by_md5';
        
        $response = Http::withToken($token)
            ->acceptJson()
            ->post($url, [
                'md5' => $md5,
            ]);

        $statusCode = $response->status();
        $body = $response->json() ?? [];
        
        // Log the full response for debugging
        Log::info('Bakong payment check', [
            'md5' => $md5,
            'url' => $url,
            'http_status' => $statusCode,
            'response_code' => $body['responseCode'] ?? null,
            'response_message' => $body['responseMessage'] ?? $body['message'] ?? null,
            'has_data' => isset($body['data']),
            'data_keys' => isset($body['data']) && is_array($body['data']) ? array_keys($body['data']) : [],
            'has_hash' => !empty(data_get($body, 'data.hash')),
            'hash_value' => data_get($body, 'data.hash'),
            'full_response' => $body,
        ]);

        if (! $response->successful()) {
            $errorMessage = 'Bakong transaction status check failed. HTTP Status: ' . $statusCode;
            if (!empty($body['responseMessage'] ?? $body['message'] ?? null)) {
                $errorMessage .= ' - Message: ' . ($body['responseMessage'] ?? $body['message']);
            }
            $errorMessage .= ' - Response: ' . $response->body();
            
            throw new RuntimeException($errorMessage);
        }

        // Check multiple possible response structures
        $responseCode = $body['responseCode'] ?? null;
        $hash = data_get($body, 'data.hash');
        
        // Some APIs might return hash in different locations or formats
        $hashAlternatives = [
            data_get($body, 'data.hash'),
            data_get($body, 'data.transactionHash'),
            data_get($body, 'hash'),
            data_get($body, 'transactionHash'),
        ];
        
        $hasHash = false;
        foreach ($hashAlternatives as $altHash) {
            if (!empty($altHash)) {
                $hasHash = true;
                $hash = $altHash;
                break;
            }
        }
        
        // Payment is considered paid if:
        // 1. Response code is 0 (success)
        // 2. AND there's a hash (indicating transaction was processed)
        $paid = $responseCode === 0 && $hasHash;
        
        $result = [
            'paid' => $paid,
            'raw' => $body,
            'diagnostic' => [
                'response_code' => $responseCode,
                'has_hash' => $hasHash,
                'hash_value' => $hash,
                'http_status' => $statusCode,
                'response_message' => $body['responseMessage'] ?? $body['message'] ?? null,
            ],
        ];

        // Log if payment should be paid but isn't detected
        if ($responseCode === 0 && !$hasHash) {
            Log::warning('Bakong payment check: Response code is 0 (success) but no hash found', [
                'md5' => $md5,
                'response_code' => $responseCode,
                'body_structure' => $body,
            ]);
        }

        return $result;
    }

    private function resolveCurrency(): string
    {
        $currency = strtoupper((string) Config::get('bakong.currency', KHQRData::CURRENCY_USD));

        return in_array($currency, [
            KHQRData::CURRENCY_USD,
            KHQRData::CURRENCY_KHR,
        ], true) ? $currency : KHQRData::CURRENCY_USD;
    }

    private function resolveBaseUrl(): string
    {
        $environment = strtolower((string) Config::get('bakong.environment', 'production'));
        $baseUrls = Config::get('bakong.base_urls', []);

        return rtrim($baseUrls[$environment] ?? $baseUrls['production'] ?? 'https://api-bakong.nbc.gov.kh/v1', '/');
    }

    private function assertEnabled(): void
    {
        if (! Config::get('bakong.enabled', true)) {
            throw new RuntimeException('Bakong integration is disabled.');
        }

        foreach (['bank_account', 'merchant_name', 'merchant_city'] as $key) {
            if (blank(Config::get("bakong.{$key}"))) {
                throw new RuntimeException(sprintf('Bakong configuration "%s" is missing.', $key));
            }
        }
    }
}


