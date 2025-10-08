<?php

use App\Models\Item;
use Livewire\Volt\Component;

new class extends Component
{
    public function with(): array
    {
        return [
            'items' => Item::with('payments')->latest()->get(),
        ];
    }
}; ?>

<div>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6">
            <flux:heading size="xl">Available Items</flux:heading>
            <flux:text>Select an item to make a payment using BML Connect</flux:text>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($items as $item)
                <div class="overflow-hidden rounded-lg bg-white shadow-md dark:bg-zinc-700">
                    @if ($item->image)
                        <div class="relative aspect-square w-full overflow-hidden bg-zinc-100 dark:bg-zinc-800">
                            <img src="{{ $item->image }}" alt="{{ $item->title }}"
                                class="h-full w-full object-cover transition-transform hover:scale-105">

                            @if ($item->hasConfirmedPayment())
                                <div class="absolute right-3 top-3">
                                    <flux:badge variant="solid" color="green">Paid</flux:badge>
                                </div>
                            @elseif ($item->hasPendingPayment())
                                <div class="absolute right-3 top-3">
                                    <flux:badge variant="solid" color="blue">Pending</flux:badge>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="p-6">
                        <flux:heading class="mb-2" size="lg">{{ $item->title }}</flux:heading>
                        <flux:text class="mb-4 line-clamp-2">{{ $item->description }}</flux:text>

                        <div class="mb-4">
                            <flux:text class="text-2xl font-bold">
                                MVR {{ number_format($item->amount / 100, 2) }}
                            </flux:text>
                        </div>

                        @if ($item->hasConfirmedPayment())
                            <flux:button href="{{ route('items.show', $item) }}" variant="filled" icon="eye"
                                class="w-full">
                                View Details
                            </flux:button>
                        @elseif ($item->hasPendingPayment())
                            <flux:button href="{{ route('items.show', $item) }}" variant="outline" icon="clock"
                                class="w-full">
                                Check Status
                            </flux:button>
                        @else
                            <flux:button href="{{ route('items.show', $item) }}" variant="primary" icon="credit-card"
                                class="w-full">
                                Pay Now
                            </flux:button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
