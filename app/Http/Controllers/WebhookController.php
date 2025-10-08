<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BmlConnectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(protected BmlConnectService $bmlService) {}

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('BML Webhook received', $payload);

        if (isset($payload['signature'], $payload['amount'], $payload['currency'])) {
            $isValid = $this->bmlService->verifySignature(
                $payload['amount'],
                $payload['currency'],
                $payload['signature']
            );

            if (! $isValid) {
                Log::warning('Invalid BML webhook signature', $payload);

                return response()->json(['error' => 'Invalid signature'], 400);
            }
        }

        $transactionId = $payload['transactionId'] ?? $payload['id'] ?? null;
        $state = $payload['state'] ?? null;

        if ($transactionId && $state) {
            $payment = Payment::where('transaction_id', $transactionId)->first();

            if ($payment) {
                $updateData = [
                    'state' => $state,
                    'bml_response' => $payload,
                ];

                if ($state === 'CONFIRMED') {
                    $updateData['confirmed_at'] = now();
                }

                $payment->update($updateData);

                Log::info('Payment record updated', [
                    'payment_id' => $payment->id,
                    'transaction_id' => $transactionId,
                    'state' => $state,
                ]);
            } else {
                Log::warning('Payment record not found for transaction', [
                    'transaction_id' => $transactionId,
                ]);
            }
        }

        switch ($state) {
            case 'QR_CODE_GENERATED':
                Log::info('Transaction QR code generated', [
                    'transactionId' => $transactionId,
                ]);
                break;

            case 'CONFIRMED':
                Log::info('Transaction confirmed', [
                    'transactionId' => $transactionId,
                    'localId' => $payload['localId'] ?? null,
                ]);
                break;

            case 'CANCELLED':
                Log::info('Transaction cancelled', [
                    'transactionId' => $transactionId,
                ]);
                break;

            case 'REFUND_REQUESTED':
                Log::info('Refund requested', [
                    'transactionId' => $transactionId,
                ]);
                break;

            case 'REFUNDED':
                Log::info('Transaction refunded', [
                    'transactionId' => $transactionId,
                ]);
                break;
        }

        return response()->json(['message' => 'Webhook processed']);
    }
}
