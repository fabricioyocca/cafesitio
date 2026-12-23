<?php

namespace Database\Factories;

use App\Models\OnlineCheckout;
use App\Models\TableGuest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<OnlineCheckout>
 */
class OnlineCheckoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'table_guest_id' => TableGuest::factory(),
            'table_session_id' => fn (array $attributes): int => TableGuest::query()->findOrFail($attributes['table_guest_id'])->table_session_id,
            'order_ids' => [],
            'amount' => 7000,
            'tip' => 0,
            'preference_id' => fake()->unique()->uuid(),
            'payment_url' => 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=prueba',
            'expires_at' => now()->addMinutes(10),
        ];
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['expires_at' => now()->subMinute()]);
    }
}
