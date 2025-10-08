<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BmlConnectService
{
    public function __construct(
        protected string $apiKey,
        protected string $clientId,
        protected string $baseUrl
    ) {}

    public function createTransaction(
        int $amount,
        string $currency,
        ?string $localId = null,
        ?string $customerReference = null,
        ?string $provider = null,
        ?string $redirectUrl = null
    ): array {
        $signature = $this->generateSignature($amount, $currency);

        $payload = [
            'amount' => $amount,
            'currency' => $currency,
            'signature' => $signature,
            'deviceId' => $this->clientId,
            'appVersion' => '1.0',
            'apiVersion' => '2.0',
            'signMethod' => 'sha1',
        ];

        if ($localId) {
            $payload['localId'] = $localId;
        }

        if ($customerReference) {
            $payload['customerReference'] = $customerReference;
        }

        if ($provider !== null) {
            $payload['provider'] = $provider;
        }

        if ($redirectUrl) {
            $payload['redirectUrl'] = $redirectUrl;
        }

        $response = Http::withHeaders([
            'Authorization' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/transactions", $payload);

        // Log the response for debugging
        logger()->info('BML API Response', [
            'status' => $response->status(),
            'body' => $response->body(),
            'payload' => $payload,
        ]);

        if (! $response->successful()) {
            $error = $response->json();
            throw new \RuntimeException(
                $error['message'] ?? 'BML API Error',
                $response->status()
            );
        }

        return $response->json();
    }

    public function getTransaction(string $transactionId): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->apiKey,
            'Accept' => 'application/json',
        ])->get("{$this->baseUrl}/transactions/{$transactionId}");

        return $response->json();
    }

    public function listTransactions(int $page = 1): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->apiKey,
            'Accept' => 'application/json',
        ])->get("{$this->baseUrl}/transactions", [
            'page' => $page,
        ]);

        return $response->json();
    }

    public function verifySignature(int $amount, string $currency, string $signature): bool
    {
        $expectedSignature = $this->generateSignature($amount, $currency);

        return hash_equals($expectedSignature, $signature);
    }

    protected function generateSignature(int $amount, string $currency): string
    {
        $data = "amount={$amount}&currency={$currency}&apiKey={$this->apiKey}";

        return base64_encode(sha1($data, true));
    }
}
