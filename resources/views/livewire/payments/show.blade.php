<?php

use App\Models\Payment;
use App\Services\BmlConnectService;
use Livewire\Volt\Component;

new class extends Component
{
    public Payment $payment;

    public ?array $latestTransaction = null;

    public ?string $errorMessage = null;

    public function mount(Payment $payment): void
    {
        $this->payment = $payment->load('item');
    }

    public function refreshStatus(): void
    {
        try {
            $bmlService = app(BmlConnectService::class);
            $this->latestTransaction = $bmlService->getTransaction($this->payment->transaction_id);

            if (isset($this->latestTransaction['state'])) {
                $this->payment->update([
                    'state' => $this->latestTransaction['state'],
                    'bml_response' => $this->latestTransaction,
                    'confirmed_at' => $this->latestTransaction['state'] === 'CONFIRMED' ? now() : $this->payment->confirmed_at,
                ]);

                $this->payment->refresh();
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Failed to refresh status: '.$e->getMessage();
        }
    }
}; ?>

<div>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <flux:heading size="xl">Payment Details</flux:heading>
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                    Transaction ID: {{ $payment->transaction_id }}
                </flux:text>
            </div>
            <flux:button href="{{ route('payments.index') }}" variant="ghost" icon="arrow-left">
                Back to Payments
            </flux:button>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Main Payment Info -->
            <div class="lg:col-span-2">
                <div class="rounded-lg bg-white p-6 shadow dark:bg-zinc-700">
                    <div class="mb-6 flex items-start justify-between">
                        <div>
                            <flux:heading size="lg" class="mb-2">Payment Information</flux:heading>
                            @php
                                $badgeColor = match ($payment->state) {
                                    'CONFIRMED' => 'green',
                                    'CANCELLED' => 'orange',
                                    'REFUNDED' => 'red',
                                    'VOIDED' => 'purple',
                                    default => 'blue',
                                };
                            @endphp
                            <flux:badge color="{{ $badgeColor }}" size="lg">
                                {{ $payment->state }}
                            </flux:badge>
                        </div>
                        <flux:button wire:click="refreshStatus" variant="outline" size="sm" icon="arrow-path">
                            Refresh Status
                        </flux:button>
                    </div>

                    @if ($errorMessage)
                        <flux:callout variant="danger" class="mb-4">
                            {{ $errorMessage }}
                        </flux:callout>
                    @endif

                    <div class="space-y-4">
                        <div>
                            <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Amount</flux:text>
                            <flux:heading size="xl">MVR {{ number_format($payment->amount / 100, 2) }}</flux:heading>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Currency</flux:text>
                                <flux:text class="font-medium">{{ $payment->currency }}</flux:text>
                            </div>

                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Created</flux:text>
                                <flux:text class="font-medium">
                                    {{ $payment->created_at->format('M d, Y H:i') }}
                                </flux:text>
                            </div>

                            @if ($payment->confirmed_at)
                                <div>
                                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Confirmed At</flux:text>
                                    <flux:text class="font-medium">
                                        {{ $payment->confirmed_at->format('M d, Y H:i') }}
                                    </flux:text>
                                </div>
                            @endif
                        </div>

                        <div>
                            <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Transaction ID</flux:text>
                            <flux:text class="break-all font-mono text-sm">
                                {{ $payment->transaction_id }}
                            </flux:text>
                        </div>

                        @if ($payment->payment_url)
                            <div>
                                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Payment URL</flux:text>
                                <a href="{{ $payment->payment_url }}" target="_blank"
                                    class="break-all text-sm text-blue-600 hover:underline dark:text-blue-400">
                                    {{ $payment->payment_url }}
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- BML Response Data -->
                @if ($payment->bml_response)
                    <div class="mt-6 rounded-lg bg-white p-6 shadow dark:bg-zinc-700 max-h-[500px] overflow-auto">
                        <flux:heading size="lg" class="mb-4">BML Response Data</flux:heading>
                        <div class="overflow-x-auto">
                            <pre
                                class="rounded bg-zinc-100 p-4 text-xs dark:bg-zinc-800">{{ json_encode($payment->bml_response, JSON_PRETTY_PRINT) }}</pre>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Item Info Sidebar -->
            <div class="lg:col-span-1">
                <div class="rounded-lg bg-white p-6 shadow dark:bg-zinc-700">
                    <flux:heading size="lg" class="mb-4">Related Item</flux:heading>

                    @if ($payment->item->image)
                        <div class="mb-4 aspect-square w-full overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                            <img src="{{ $payment->item->image }}" alt="{{ $payment->item->title }}"
                                class="h-full w-full object-cover">
                        </div>
                    @endif

                    <flux:heading size="md" class="mb-2">{{ $payment->item->title }}</flux:heading>
                    <flux:text class="mb-4 text-sm">{{ $payment->item->description }}</flux:text>

                    <div class="mb-4">
                        <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Item Price</flux:text>
                        <flux:text class="text-lg font-bold">
                            MVR {{ number_format($payment->item->amount / 100, 2) }}
                        </flux:text>
                    </div>

                    <flux:button href="{{ route('items.show', $payment->item) }}" variant="outline" class="w-full"
                        icon="arrow-right">
                        View Item
                    </flux:button>
                </div>

                <!-- Quick Stats -->
                <div class="mt-6 rounded-lg bg-white p-6 shadow dark:bg-zinc-700">
                    <flux:heading size="md" class="mb-4">Payment Stats</flux:heading>

                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <flux:text class="text-sm">Status:</flux:text>
                            <flux:text class="font-medium">{{ $payment->state }}</flux:text>
                        </div>

                        <div class="flex justify-between">
                            <flux:text class="text-sm">Confirmed:</flux:text>
                            <flux:text class="font-medium">
                                {{ $payment->isConfirmed() ? 'Yes' : 'No' }}
                            </flux:text>
                        </div>

                        <div class="flex justify-between">
                            <flux:text class="text-sm">Pending:</flux:text>
                            <flux:text class="font-medium">
                                {{ $payment->isPending() ? 'Yes' : 'No' }}
                            </flux:text>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
