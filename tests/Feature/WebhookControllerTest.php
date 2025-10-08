<?php

use App\Models\Item;
use App\Models\Payment;
use App\Services\BmlConnectService;
use Illuminate\Support\Facades\Log;

use function Pest\Laravel\mock;

test('it processes webhook with valid signature', function () {
    Log::shouldReceive('info')->times(3);

    $mockService = mock(BmlConnectService::class);
    $mockService->shouldReceive('verifySignature')
        ->once()
        ->with(2000, 'MVR', 'valid-signature')
        ->andReturn(true);

    $item = Item::factory()->create(['amount' => 2000]);
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_123',
        'amount' => 2000,
    ]);

    $payload = [
        'transactionId' => 'txn_123',
        'state' => 'CONFIRMED',
        'amount' => 2000,
        'currency' => 'MVR',
        'signature' => 'valid-signature',
        'localId' => 'item-1',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();
    $response->assertJson(['message' => 'Webhook processed']);

    $payment->refresh();
    expect($payment->state)->toBe('CONFIRMED');
    expect($payment->confirmed_at)->not->toBeNull();
});

test('it rejects webhook with invalid signature', function () {
    Log::shouldReceive('info')->once();
    Log::shouldReceive('warning')->once();

    $mockService = mock(BmlConnectService::class);
    $mockService->shouldReceive('verifySignature')
        ->once()
        ->with(2000, 'MVR', 'invalid-signature')
        ->andReturn(false);

    $payload = [
        'transactionId' => 'txn_123',
        'state' => 'CONFIRMED',
        'amount' => 2000,
        'currency' => 'MVR',
        'signature' => 'invalid-signature',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertBadRequest();
    $response->assertJson(['error' => 'Invalid signature']);
});

test('it processes webhook without signature verification', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_123',
    ]);

    $payload = [
        'transactionId' => 'txn_123',
        'state' => 'CANCELLED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('CANCELLED');
});

test('it logs qr code generated state', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_123',
    ]);

    $payload = [
        'transactionId' => 'txn_123',
        'state' => 'QR_CODE_GENERATED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('QR_CODE_GENERATED');
});

test('it logs confirmed state', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_123',
    ]);

    $payload = [
        'transactionId' => 'txn_123',
        'localId' => 'item-1',
        'state' => 'CONFIRMED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('CONFIRMED');
    expect($payment->confirmed_at)->not->toBeNull();
});

test('it logs cancelled state', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_456',
    ]);

    $payload = [
        'transactionId' => 'txn_456',
        'state' => 'CANCELLED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('CANCELLED');
});

test('it logs refund requested state', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_789',
    ]);

    $payload = [
        'transactionId' => 'txn_789',
        'state' => 'REFUND_REQUESTED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('REFUND_REQUESTED');
});

test('it logs refunded state', function () {
    Log::shouldReceive('info')->times(3);

    $item = Item::factory()->create();
    $payment = Payment::factory()->create([
        'item_id' => $item->id,
        'transaction_id' => 'txn_999',
    ]);

    $payload = [
        'transactionId' => 'txn_999',
        'state' => 'REFUNDED',
    ];

    $response = $this->postJson(route('webhooks.bml'), $payload);

    $response->assertSuccessful();

    $payment->refresh();
    expect($payment->state)->toBe('REFUNDED');
});
