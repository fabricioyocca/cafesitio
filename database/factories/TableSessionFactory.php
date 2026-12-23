<?php

namespace Database\Factories;

use App\Models\DiningTable;
use App\Models\TableSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TableSession>
 */
class TableSessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'dining_table_id' => DiningTable::factory(),
            'code' => '4821',
            'is_open' => true,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn (): array => ['is_open' => null, 'closed_at' => now()]);
    }
}
