<?php

use App\Models\Item;
use App\Models\Payment;
use App\Services\BmlConnectService;
use Livewire\Attributes\Url;
use Livewire\Volt\Component;

new class extends Component {
    public Item $item;

    #[Url]
    public ?string $transactionId = null;

    public ?array $transaction = null;

    public bool $processing = false;

    public ?string $errorMessage = null;

    public function mount(Item $item): void
    {
        $this->item = $item->load('payments');

        // If returning from payment and we have a transactionId in URL
        if ($this->transactionId) {
            $this->checkTransactionStatus();
        } elseif ($this->item->payments->isNotEmpty()) {
            // If no transactionId but item has payments, show the latest one
            $latestPayment = $this->item->payments->sortByDesc('created_at')->first();
            if ($latestPayment && $latestPayment->state === 'INITIATED') {
                // Check status of the latest pending payment
                $this->transactionId = $latestPayment->transaction_id;
                $this->checkTransactionStatus();
            }
        }
    }

    public function initiatePayment(): void
    {
        $this->processing = true;
        $this->errorMessage = null;

        try {
            // Check if item already has a confirmed payment
            if ($this->item->hasConfirmedPayment()) {
                $this->errorMessage = 'This item has already been paid for.';
                $this->processing = false;

                return;
            }

            // Check if there's already a pending payment
            if ($this->item->hasPendingPayment()) {
                $this->errorMessage = 'There is already a pending payment for this item. Please complete or cancel it first.';
                $this->processing = false;

                return;
            }

            $bmlService = app(BmlConnectService::class);

            $this->transaction = $bmlService->createTransaction(
                amount: $this->item->amount,
                currency: 'MVR',
                localId: "item-{$this->item->id}",
                customerReference: $this->item->title,
                provider: null, // Let BML API determine the provider
                redirectUrl: route('items.show', ['item' => $this->item->id]),
            );

            $this->transactionId = $this->transaction['id'] ?? null;

            // Store the payment record before redirecting
            $payment = Payment::create([
                'item_id' => $this->item->id,
                'transaction_id' => $this->transactionId,
                'amount' => $this->item->amount,
                'currency' => 'MVR',
                'state' => $this->transaction['state'] ?? 'INITIATED',
                'payment_url' => $this->transaction['url'] ?? null,
                'bml_response' => $this->transaction,
            ]);

            // Reload item to include the new payment
            $this->item->load('payments');

            // Redirect to BML payment page if URL is provided
            if (isset($this->transaction['url'])) {
                $this->redirect($this->transaction['url'], navigate: false);
            } elseif (empty($this->transaction)) {
                $this->errorMessage = 'Failed to create payment. Empty response from payment gateway.';
            }
        } catch (\Exception $e) {
            logger()->error('BML Payment Error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $this->errorMessage = 'An error occurred: ' . $e->getMessage();
        } finally {
            $this->processing = false;
        }
    }

    public function checkTransactionStatus(): void
    {
        if (!$this->transactionId) {
            return;
        }

        try {
            $bmlService = app(BmlConnectService::class);
            $this->transaction = $bmlService->getTransaction($this->transactionId);

            logger()->info('Transaction status checked', [
                'transaction_id' => $this->transactionId,
                'state' => $this->transaction['state'] ?? 'unknown',
            ]);

            // Update the payment record
            $payment = Payment::where('transaction_id', $this->transactionId)->first();
            if ($payment && isset($this->transaction['state'])) {
                $payment->update([
                    'state' => $this->transaction['state'],
                    'bml_response' => $this->transaction,
                    'confirmed_at' => $this->transaction['state'] === 'CONFIRMED' ? now() : null,
                ]);

                // Reload the item with updated payments
                $this->item->load('payments');

                logger()->info('Payment record updated', [
                    'payment_id' => $payment->id,
                    'state' => $payment->state,
                ]);
            } elseif (!$payment) {
                logger()->warning('Payment record not found for transaction', [
                    'transaction_id' => $this->transactionId,
                ]);
            }
        } catch (\Exception $e) {
            logger()->error('Failed to check transaction status', [
                'transaction_id' => $this->transactionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->errorMessage = 'Failed to check transaction status: ' . $e->getMessage();
        }
    }
}; ?>

<div>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <flux:heading size="xl">Payment for {{ $item->title }}</flux:heading>
            <flux:button href="{{ route('items.index') }}" icon="arrow-left" variant="ghost">
                Back to Items
            </flux:button>
        </div>

        <div class="flex overflow-hidden rounded-lg bg-white shadow-md dark:bg-zinc-700">
            @if ($item->image)
                <div class="aspect-square max-h-80 min-h-72 w-full overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                    <img alt="{{ $item->title }}" class="h-full w-full object-cover transition-transform hover:scale-105"
                        src="{{ $item->image }}">
                </div>
            @endif

            <div class="p-6">
                <flux:heading class="mb-4" size="xl">{{ $item->title }}</flux:heading>
                <flux:text class="mb-6">{{ $item->description }}</flux:text>

                <div class="mb-6">
                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Amount</flux:text>
                    <flux:heading size="2xl">
                        MVR {{ number_format($item->amount / 100, 2) }}
                    </flux:heading>
                </div>

                @if ($item->hasConfirmedPayment())
                    <flux:callout class="mb-4" variant="success">
                        This item has been paid for successfully.
                    </flux:callout>
                @elseif ($item->hasPendingPayment())
                    <flux:callout class="mb-4" variant="warning">
                        There is a pending payment for this item.
                    </flux:callout>
                @endif

                @if (!$transaction && !$item->hasConfirmedPayment())
                    <flux:button class="w-full" variant="primary" wire:click="initiatePayment">
                        Initiate Payment
                    </flux:button>
                @endif

                @if ($errorMessage)
                    <flux:callout class="mt-4" variant="danger">
                        {{ $errorMessage }}
                    </flux:callout>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-2">
            <div>
                @if ($item->payments->isNotEmpty())
                    <div class="mt-6">
                        <flux:heading class="mb-4" size="lg">Payment History</flux:heading>
                        <div class="space-y-3">
                            @foreach ($item->payments as $payment)
                                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                                                {{ $payment->created_at->format('M d, Y H:i') }}
                                            </flux:text>
                                            <flux:text class="font-mono text-sm">
                                                {{ $payment->transaction_id }}
                                            </flux:text>
                                        </div>
                                        @php
                                            $badgeVariant = match ($payment->state) {
                                                'CONFIRMED' => 'green',
                                                'CANCELLED' => 'orange',
                                                'REFUNDED' => 'red',
                                                'VOIDED' => 'purple',
                                                default => 'blue',
                                            };
                                        @endphp
                                        <flux:badge color="{{ $badgeVariant }}">
                                            {{ $payment->state }}
                                        </flux:badge>
                                    </div>
                                    <div class="mt-2">
                                        <flux:text>MVR {{ number_format($payment->amount / 100, 2) }}</flux:text>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($transaction)
                <div class="mt-0 sm:mt-6">
                    <flux:heading class="mb-4" size="lg">Payment Details</flux:heading>
                    <div class="rounded-lg bg-white p-6 shadow-md dark:bg-zinc-700">
                        @if (isset($transaction['qrCode']['url']))
                            <div class="mb-6">
                                <flux:text class="mb-2">Scan this QR code with BML app:</flux:text>
                                <img alt="Payment QR Code" class="mx-auto h-64 w-64"
                                    src="{{ $transaction['qrCode']['url'] }}">
                            </div>
                        @endif

                        <div class="space-y-3">
                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Transaction ID</flux:text>
                                <flux:text class="font-mono">{{ $transaction['id'] ?? 'N/A' }}</flux:text>
                            </div>

                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Status</flux:text>
                                @php
                                    $state = $transaction['state'] ?? 'UNKNOWN';
                                    $badgeVariant = match ($state) {
                                        'CONFIRMED' => 'green',
                                        'CANCELLED' => 'orange',
                                        'REFUNDED' => 'red',
                                        'VOIDED' => 'purple',
                                        default => 'blue',
                                    };
                                @endphp
                                <flux:badge color="{{ $badgeVariant }}">{{ $state }}</flux:badge>
                            </div>

                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Amount</flux:text>
                                <flux:text>MVR {{ number_format(($transaction['amount'] ?? 0) / 100, 2) }}</flux:text>
                            </div>

                            @if (isset($transaction['customerReference']))
                                <div>
                                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Reference</flux:text>
                                    <flux:text>{{ $transaction['customerReference'] }}</flux:text>
                                </div>
                            @endif
                        </div>

                        <flux:button class="mt-6 w-full" variant="outline" wire:click="checkTransactionStatus">
                            Refresh Status
                        </flux:button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
