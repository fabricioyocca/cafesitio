<?php

namespace Database\Factories;

use App\Enums\ProductOptionType;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductOption>
 */
class ProductOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'type' => ProductOptionType::Removable,
            'name' => fake()->word(),
            'price' => 0,
            'sort_order' => 0,
        ];
    }

    public function extra(int $price = 1000): static
    {
        return $this->state(fn (): array => ['type' => ProductOptionType::Extra, 'price' => $price]);
    }
}
