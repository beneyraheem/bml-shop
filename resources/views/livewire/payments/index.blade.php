<?php

use App\Models\Payment;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $filter = 'all';

    public function with(): array
    {
        $query = Payment::with(['item'])
            ->latest();

        if ($this->filter !== 'all') {
            $query->where('state', strtoupper($this->filter));
        }

        return [
            'payments' => $query->paginate(5),
            'stats' => [
                'total' => Payment::count(),
                'confirmed' => Payment::where('state', 'CONFIRMED')->count(),
                'qr_code_generated' => Payment::where('state', 'QR_CODE_GENERATED')->count(),
                'voided' => Payment::where('state', 'VOIDED')->count(),
            ],
        ];
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }
}; ?>

<div>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <flux:heading size="xl">Payments</flux:heading>
            <flux:text>View and manage all payment transactions</flux:text>
        </div>

        <!-- Stats Cards -->
        <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow dark:bg-zinc-700">
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Total Payments</flux:text>
                <flux:heading size="lg">{{ $stats['total'] }}</flux:heading>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-zinc-700">
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Confirmed</flux:text>
                <flux:heading size="lg" class="text-green-600">{{ $stats['confirmed'] }}</flux:heading>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-zinc-700">
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">QR Code Generated</flux:text>
                <flux:heading size="lg" class="text-blue-600">{{ $stats['qr_code_generated'] }}</flux:heading>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-zinc-700">
                <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">Voided</flux:text>
                <flux:heading size="lg" class="text-orange-600">{{ $stats['voided'] }}</flux:heading>
            </div>
        </div>

        <!-- Filter Buttons -->
        <div class="mb-6 flex flex-wrap gap-2">
            <flux:button
                wire:click="$set('filter', 'all')"
                variant="{{ $filter === 'all' ? 'primary' : 'outline' }}"
                size="sm">
                All
            </flux:button>
            <flux:button
                wire:click="$set('filter', 'confirmed')"
                variant="{{ $filter === 'confirmed' ? 'primary' : 'outline' }}"
                size="sm">
                Confirmed
            </flux:button>
            <flux:button
                wire:click="$set('filter', 'qr_code_generated')"
                variant="{{ $filter === 'qr_code_generated' ? 'primary' : 'outline' }}"
                size="sm">
                QR Code Generated
            </flux:button>
            <flux:button
                wire:click="$set('filter', 'voided')"
                variant="{{ $filter === 'voided' ? 'primary' : 'outline' }}"
                size="sm">
                Voided
            </flux:button>
        </div>

        <!-- Payments Table -->
        <div class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="border-b border-zinc-200 dark:border-zinc-600">
                        <tr>
                            <th class="px-6 py-3 text-left text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Transaction ID
                            </th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Item
                            </th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Amount
                            </th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Status
                            </th>
                            <th class="px-6 py-3 text-left text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Date
                            </th>
                            <th class="px-6 py-3 text-right text-sm font-medium text-zinc-600 dark:text-zinc-300">
                                Actions
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-600">
                        @forelse ($payments as $payment)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-700">
                                <td class="px-6 py-4">
                                    <flux:text class="font-mono text-sm">
                                        {{ Str::limit($payment->transaction_id, 20) }}
                                    </flux:text>
                                </td>
                                <td class="px-6 py-4">
                                    <flux:text>{{ $payment->item->title }}</flux:text>
                                </td>
                                <td class="px-6 py-4">
                                    <flux:text class="font-semibold">
                                        MVR {{ number_format($payment->amount / 100, 2) }}
                                    </flux:text>
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $badgeColor = match ($payment->state) {
                                            'CONFIRMED' => 'green',
                                            'CANCELLED' => 'orange',
                                            'REFUNDED' => 'red',
                                            'VOIDED' => 'purple',
                                            default => 'blue',
                                        };
                                    @endphp
                                    <flux:badge color="{{ $badgeColor }}">
                                        {{ $payment->state }}
                                    </flux:badge>
                                </td>
                                <td class="px-6 py-4">
                                    <flux:text class="text-sm text-zinc-600 dark:text-zinc-400">
                                        {{ $payment->created_at->format('M d, Y H:i') }}
                                    </flux:text>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <flux:button
                                        href="{{ route('payments.show', $payment) }}"
                                        variant="ghost"
                                        size="sm"
                                        icon="eye">
                                        View
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <flux:text class="text-zinc-500">No payments found</flux:text>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="border-t border-zinc-200 px-6 py-4 dark:border-zinc-600">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
