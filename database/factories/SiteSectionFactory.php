<?php

namespace Database\Factories;

use App\Models\SiteSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSection>
 */
class SiteSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'eyebrow' => fake()->word(),
            'title' => fake()->sentence(3),
            'body' => fake()->paragraph(),
        ];
    }
}
