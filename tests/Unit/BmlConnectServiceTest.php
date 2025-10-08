<?php

use App\Services\BmlConnectService;
use Illuminate\Support\Facades\Http;

uses()->group('unit');

beforeEach(function () {
    $this->service = new BmlConnectService(
        apiKey: 'test-api-key',
        clientId: 'test-client-id',
        baseUrl: 'https://api.test.example.com'
    );
});

test('it generates correct signature', function () {
    $amount = 2000;
    $currency = 'MVR';

    $expectedData = "amount={$amount}&currency={$currency}&apiKey=test-api-key";
    $expectedSignature = base64_encode(sha1($expectedData, true));

    $reflection = new ReflectionClass($this->service);
    $method = $reflection->getMethod('generateSignature');
    $method->setAccessible(true);

    $signature = $method->invoke($this->service, $amount, $currency);

    expect($signature)->toBe($expectedSignature);
});

test('it verifies signature correctly', function () {
    $amount = 2000;
    $currency = 'MVR';

    $reflection = new ReflectionClass($this->service);
    $method = $reflection->getMethod('generateSignature');
    $method->setAccessible(true);

    $validSignature = $method->invoke($this->service, $amount, $currency);

    expect($this->service->verifySignature($amount, $currency, $validSignature))->toBeTrue();
    expect($this->service->verifySignature($amount, $currency, 'invalid-signature'))->toBeFalse();
});

test('it creates transaction with required fields', function () {
    Http::fake([
        'api.test.example.com/transactions' => Http::response([
            'id' => 'txn_123',
            'amount' => 2000,
            'currency' => 'MVR',
            'state' => 'QR_CODE_GENERATED',
            'qrCode' => [
                'url' => 'https://example.com/qr.png',
            ],
        ], 200),
    ]);

    $result = $this->service->createTransaction(
        amount: 2000,
        currency: 'MVR'
    );

    expect($result)->toHaveKey('id', 'txn_123');
    expect($result)->toHaveKey('amount', 2000);
    expect($result)->toHaveKey('currency', 'MVR');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.test.example.com/transactions'
            && $request->hasHeader('Authorization', 'test-api-key')
            && $request['amount'] === 2000
            && $request['currency'] === 'MVR'
            && $request['deviceId'] === 'test-client-id';
    });
});

test('it creates transaction with optional fields', function () {
    Http::fake([
        'api.test.example.com/transactions' => Http::response(['id' => 'txn_123'], 200),
    ]);

    $this->service->createTransaction(
        amount: 2000,
        currency: 'MVR',
        localId: 'local-123',
        customerReference: 'Invoice 123',
        provider: 'bml_epos',
        redirectUrl: 'https://example.com/return'
    );

    Http::assertSent(function ($request) {
        return $request['localId'] === 'local-123'
            && $request['customerReference'] === 'Invoice 123'
            && $request['provider'] === 'bml_epos'
            && $request['redirectUrl'] === 'https://example.com/return';
    });
});

test('it retrieves transaction by id', function () {
    $transactionId = 'txn_123';

    Http::fake([
        "api.test.example.com/transactions/{$transactionId}" => Http::response([
            'id' => $transactionId,
            'state' => 'CONFIRMED',
        ], 200),
    ]);

    $result = $this->service->getTransaction($transactionId);

    expect($result)->toHaveKey('id', $transactionId);
    expect($result)->toHaveKey('state', 'CONFIRMED');

    Http::assertSent(function ($request) use ($transactionId) {
        return $request->url() === "https://api.test.example.com/transactions/{$transactionId}"
            && $request->hasHeader('Authorization', 'test-api-key');
    });
});

test('it lists transactions with pagination', function () {
    Http::fake([
        'api.test.example.com/transactions*' => Http::response([
            'count' => 100,
            'items' => [
                ['id' => 'txn_1'],
                ['id' => 'txn_2'],
            ],
        ], 200),
    ]);

    $result = $this->service->listTransactions(page: 2);

    expect($result)->toHaveKey('count', 100);
    expect($result)->toHaveKey('items');

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'page=2')
            && $request->hasHeader('Authorization', 'test-api-key');
    });
});
