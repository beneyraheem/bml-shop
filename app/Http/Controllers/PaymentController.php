<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Services\BmlConnectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(protected BmlConnectService $bmlService) {}

    public function createTransaction(Request $request, int $item): JsonResponse
    {

        $validated = $request->validate([
            'redirectUrl' => 'nullable|url',
        ]);

        $itemModel = Item::findOrFail($item);

        $transaction = $this->bmlService->createTransaction(
            amount: $itemModel->amount,
            currency: 'MVR',
            localId: "item-{$itemModel->id}",
            customerReference: $itemModel->title,
            provider: null, // Let BML API determine the provider
            redirectUrl: $validated['redirectUrl'] ?? null
        );

        return response()->json($transaction);
    }

    public function getTransaction(string $transactionId): JsonResponse
    {
        $transaction = $this->bmlService->getTransaction($transactionId);

        return response()->json($transaction);
    }

    public function listTransactions(Request $request): JsonResponse
    {
        $page = $request->query('page', 1);
        $transactions = $this->bmlService->listTransactions($page);

        return response()->json($transactions);
    }
}
