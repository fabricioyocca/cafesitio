<?php

namespace Database\Factories;

use App\Models\TableGuest;
use App\Models\TableSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TableGuest>
 */
class TableGuestFactory extends Factory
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
            'name' => fake()->firstName(),
            'token_hash' => hash('sha256', Str::random(40)),
            'cart' => [],
        ];
    }

    /**
     * Guest recognised by the given cookie value.
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (): array => ['token_hash' => hash('sha256', $token)]);
    }
}
