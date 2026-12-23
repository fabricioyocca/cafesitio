<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'name' => fake()->words(2, true),
            'quantity' => 1,
            'unit_price' => fake()->numberBetween(20, 100) * 100,
            'removed_ingredients' => [],
            'extras' => [],
            'note' => null,
        ];
    }
}
