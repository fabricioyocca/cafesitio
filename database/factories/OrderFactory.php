<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\TableGuest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'table_guest_id' => TableGuest::factory(),
            'business_date' => now(config('ordering.timezone'))->toDateString(),
            'number' => fake()->unique()->numberBetween(1, 9999),
            'status' => OrderStatus::New,
            'total' => fake()->numberBetween(20, 200) * 100,
        ];
    }
}
