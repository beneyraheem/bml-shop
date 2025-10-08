<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_id' => \App\Models\Item::factory(),
            'transaction_id' => fake()->uuid(),
            'amount' => fake()->numberBetween(100, 100000),
            'currency' => 'MVR',
            'state' => 'INITIATED',
            'payment_url' => fake()->url(),
            'bml_response' => [
                'id' => fake()->uuid(),
                'amount' => fake()->numberBetween(100, 100000),
                'currency' => 'MVR',
                'state' => 'INITIATED',
            ],
        ];
    }

    public function confirmed(): static
    {
        return $this->state([
            'state' => 'CONFIRMED',
            'confirmed_at' => now(),
            'bml_response' => [
                'id' => fake()->uuid(),
                'amount' => fake()->numberBetween(100, 100000),
                'currency' => 'MVR',
                'state' => 'CONFIRMED',
            ],
        ]);
    }

    public function cancelled(): static
    {
        return $this->state([
            'state' => 'CANCELLED',
            'bml_response' => [
                'id' => fake()->uuid(),
                'amount' => fake()->numberBetween(100, 100000),
                'currency' => 'MVR',
                'state' => 'CANCELLED',
            ],
        ]);
    }

    public function pending(): static
    {
        return $this->state([
            'state' => 'INITIATED',
        ]);
    }
}
