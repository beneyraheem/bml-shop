<?php

use App\Models\Item;
use Illuminate\Support\Facades\Http;

test('it creates a payment transaction for an item', function () {
    Http::fake([
        '*/transactions' => Http::response([
            'id' => 'txn_123',
            'amount' => 5000,
            'currency' => 'MVR',
            'state' => 'QR_CODE_GENERATED',
            'qrCode' => [
                'url' => 'https://example.com/qr.png',
            ],
        ], 200),
    ]);

    $item = Item::factory()->create([
        'title' => 'Test Item',
        'amount' => 5000,
    ]);

    $response = $this->withoutMiddleware()->postJson(route('payment.create', ['item' => $item->id]));

    $response->assertSuccessful();
    $response->assertJson([
        'id' => 'txn_123',
        'amount' => 5000,
        'currency' => 'MVR',
        'state' => 'QR_CODE_GENERATED',
    ]);

    Http::assertSent(function ($request) use ($item) {
        return $request->url() === config('services.bml.base_url').'/transactions'
            && $request['amount'] === 5000
            && $request['currency'] === 'MVR'
            && $request['localId'] === "item-{$item->id}"
            && $request['customerReference'] === 'Test Item'
            && (! isset($request['provider']) || $request['provider'] === null);
    });
});

test('it creates a payment transaction with redirect url', function () {
    Http::fake([
        '*/transactions' => Http::response(['id' => 'txn_456'], 200),
    ]);

    $item = Item::factory()->create(['amount' => 3000]);

    $response = $this->withoutMiddleware()->postJson(route('payment.create', ['item' => $item->id]), [
        'redirectUrl' => 'https://example.com/return',
    ]);

    $response->assertSuccessful();

    Http::assertSent(function ($request) {
        return $request['redirectUrl'] === 'https://example.com/return';
    });
});

test('it validates redirect url must be a valid url', function () {
    $item = Item::factory()->create();

    $response = $this->withoutMiddleware()->postJson(route('payment.create', ['item' => $item->id]), [
        'redirectUrl' => 'not-a-valid-url',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors('redirectUrl');
});

test('it retrieves a transaction by id', function () {
    Http::fake([
        '*/transactions/txn_123' => Http::response([
            'id' => 'txn_123',
            'state' => 'CONFIRMED',
            'amount' => 2000,
        ], 200),
    ]);

    $response = $this->getJson(route('payment.show', 'txn_123'));

    $response->assertSuccessful();
    $response->assertJson([
        'id' => 'txn_123',
        'state' => 'CONFIRMED',
    ]);
});

test('it lists transactions with pagination', function () {
    Http::fake([
        '*/transactions*' => Http::response([
            'count' => 100,
            'items' => [
                ['id' => 'txn_1'],
                ['id' => 'txn_2'],
            ],
        ], 200),
    ]);

    $response = $this->getJson(route('payment.list', ['page' => 2]));

    $response->assertSuccessful();
    $response->assertJson([
        'count' => 100,
        'items' => [
            ['id' => 'txn_1'],
            ['id' => 'txn_2'],
        ],
    ]);

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'page=2');
    });
});

test('it defaults to page 1 if no page specified', function () {
    Http::fake([
        '*/transactions*' => Http::response(['count' => 0, 'items' => []], 200),
    ]);

    $response = $this->getJson(route('payment.list'));

    $response->assertSuccessful();

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'page=1');
    });
});
