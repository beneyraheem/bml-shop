<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BmlConnectService
{
    public function __construct(
        protected string $apiKey,
        protected string $baseUrl
    ) {}

    public function createTransaction(
        int $amount,
        string $currency,
        ?string $localId = null,
        ?string $customerReference = null,
        ?string $provider = null,
        ?string $redirectUrl = null,
        ?string $webhook = null,
        ?string $customerId = null,
        ?array $order = null,
        ?array $customer = null,
        ?array $tokenizationDetails = null,
        ?string $expires = null,
        ?string $campaignCode = null,
        ?string $campaignId = null
    ): array {
        $payload = [
            'amount' => $amount,
            'currency' => $currency,
        ];

        if ($localId) {
            $payload['localId'] = $localId;
        }

        if ($customerReference) {
            $payload['customerReference'] = $customerReference;
        }

        if ($customerId) {
            $payload['customerId'] = $customerId;
        }

        if ($provider !== null) {
            $payload['provider'] = $provider;
        }

        if ($redirectUrl) {
            $payload['redirectUrl'] = $redirectUrl;
        }

        if ($webhook) {
            $payload['webhook'] = $webhook;
        }

        if ($order) {
            $payload['order'] = $order;
        }

        if ($customer) {
            $payload['customer'] = $customer;
        }

        if ($tokenizationDetails) {
            $payload['tokenizationDetails'] = $tokenizationDetails;
        }

        if ($expires) {
            $payload['expires'] = $expires;
        }

        if ($campaignCode) {
            $payload['campaignCode'] = $campaignCode;
        }

        if ($campaignId) {
            $payload['campaignId'] = $campaignId;
        }

        $response = Http::withHeaders([
            'Authorization' => $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->post("{$this->baseUrl}/public/v2/transactions", $payload);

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
        ])->get("{$this->baseUrl}/public/v2/transactions/{$transactionId}");

        if (! $response->successful()) {
            $error = $response->json();
            throw new \RuntimeException(
                $error['message'] ?? 'BML API Error',
                $response->status()
            );
        }

        return $response->json();
    }

    public function listTransactions(int $page = 1): array
    {
        $response = Http::withHeaders([
            'Authorization' => $this->apiKey,
            'Accept' => 'application/json',
        ])->get("{$this->baseUrl}/public/v2/transactions", [
            'page' => $page,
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
}
