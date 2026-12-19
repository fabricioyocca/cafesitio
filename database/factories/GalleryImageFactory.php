<?php

namespace Database\Factories;

use App\Models\GalleryImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryImage>
 */
class GalleryImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'image' => 'gallery/'.fake()->uuid().'.webp',
            'alt' => fake()->sentence(5),
            'category' => fake()->randomElement(['Cocina', 'Pastelería', 'Espacio']),
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }
}
