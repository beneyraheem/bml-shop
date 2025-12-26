<?php

use App\Services\BmlConnectService;
use Illuminate\Support\Facades\Http;

uses()->group('unit');

beforeEach(function () {
    $this->service = new BmlConnectService(
        apiKey: 'test-api-key',
        baseUrl: 'https://api.test.example.com'
    );
});

test('it creates transaction with required fields', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions' => Http::response([
            'id' => 'txn_123',
            'amount' => 2000,
            'currency' => 'MVR',
            'state' => 'QR_CODE_GENERATED',
            'url' => 'https://transaction.test.example.com/txn_123',
            'qr' => [
                'url' => 'https://example.com/qr.png',
            ],
        ], 201),
    ]);

    $result = $this->service->createTransaction(
        amount: 2000,
        currency: 'MVR'
    );

    expect($result)->toHaveKey('id', 'txn_123');
    expect($result)->toHaveKey('amount', 2000);
    expect($result)->toHaveKey('currency', 'MVR');

    Http::assertSent(function ($request) {
        return $request->url() === 'https://api.test.example.com/public/v2/transactions'
            && $request->hasHeader('Authorization', 'test-api-key')
            && $request->hasHeader('Accept', 'application/json')
            && $request->hasHeader('Content-Type', 'application/json')
            && $request['amount'] === 2000
            && $request['currency'] === 'MVR';
    });
});

test('it creates transaction with optional fields', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions' => Http::response(['id' => 'txn_123'], 201),
    ]);

    $this->service->createTransaction(
        amount: 2000,
        currency: 'MVR',
        localId: 'local-123',
        customerReference: 'Invoice 123',
        provider: 'bml_epos',
        redirectUrl: 'https://example.com/return',
        customerId: 'cust_123'
    );

    Http::assertSent(function ($request) {
        return $request['localId'] === 'local-123'
            && $request['customerReference'] === 'Invoice 123'
            && $request['provider'] === 'bml_epos'
            && $request['redirectUrl'] === 'https://example.com/return'
            && $request['customerId'] === 'cust_123';
    });
});

test('it creates transaction with tokenization details', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions' => Http::response(['id' => 'txn_123'], 201),
    ]);

    $this->service->createTransaction(
        amount: 500,
        currency: 'MVR',
        customerId: 'cust_123',
        tokenizationDetails: [
            'tokenize' => true,
            'paymentType' => 'UNSCHEDULED',
            'recurringFrequency' => 'UNSCHEDULED',
        ]
    );

    Http::assertSent(function ($request) {
        return $request['tokenizationDetails']['tokenize'] === true
            && $request['tokenizationDetails']['paymentType'] === 'UNSCHEDULED';
    });
});

test('it retrieves transaction by id', function () {
    $transactionId = 'txn_123';

    Http::fake([
        "api.test.example.com/public/v2/transactions/{$transactionId}" => Http::response([
            'id' => $transactionId,
            'state' => 'CONFIRMED',
        ], 200),
    ]);

    $result = $this->service->getTransaction($transactionId);

    expect($result)->toHaveKey('id', $transactionId);
    expect($result)->toHaveKey('state', 'CONFIRMED');

    Http::assertSent(function ($request) use ($transactionId) {
        return $request->url() === "https://api.test.example.com/public/v2/transactions/{$transactionId}"
            && $request->hasHeader('Authorization', 'test-api-key');
    });
});

test('it lists transactions with pagination', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions*' => Http::response([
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

test('it throws exception on failed transaction creation', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions' => Http::response([
            'message' => 'Invalid API key',
        ], 401),
    ]);

    $this->service->createTransaction(
        amount: 2000,
        currency: 'MVR'
    );
})->throws(\RuntimeException::class, 'Invalid API key');

test('it throws exception on failed transaction retrieval', function () {
    Http::fake([
        'api.test.example.com/public/v2/transactions/invalid' => Http::response([
            'message' => 'Transaction not found',
        ], 404),
    ]);

    $this->service->getTransaction('invalid');
})->throws(\RuntimeException::class, 'Transaction not found');
