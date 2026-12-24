<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->streetName();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'is_public' => true,
            'accepts_takeaway' => true,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['is_public' => false]);
    }

    /**
     * Branch where test data goes when a test does not say otherwise: always the same one,
     * so tables, orders and staff created separately can be used together.
     */
    public static function sharedId(): int
    {
        return Branch::query()->orderBy('id')->value('id') ?? Branch::factory()->create()->id;
    }
}
