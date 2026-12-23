<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\TableSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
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
            'table_session_id' => TableSession::factory(),
            'business_date' => now(config('ordering.timezone'))->toDateString(),
            'method' => PaymentMethod::Cash,
            'amount' => fake()->numberBetween(20, 200) * 100,
            'tip' => 0,
        ];
    }

    public function voided(): static
    {
        return $this->state(fn (): array => ['voided_at' => now(), 'void_reason' => 'Se cargó dos veces']);
    }
}
