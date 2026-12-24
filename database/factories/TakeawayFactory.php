<?php

namespace Database\Factories;

use App\Models\Takeaway;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Takeaway>
 */
class TakeawayFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => BranchFactory::sharedId(...),
            'token' => Str::random(40),
            'name' => fake()->firstName(),
            'phone' => '3854123456',
            'cart' => [],
            'placed_at' => now(),
        ];
    }

    /**
     * Cart that was not placed yet.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => ['name' => null, 'phone' => null, 'placed_at' => null]);
    }
}
