<?php

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tagline' => 'Cocina y café',
            'phone' => fake()->phoneNumber(),
            'whatsapp' => '+54 9 11 '.fake()->numerify('####-####'),
            'email' => fake()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'map_query' => null,
            'hours' => [['days' => 'Lunes a viernes', 'time' => '8:00 — 20:00']],
            'socials' => [['network' => 'instagram', 'label' => 'Instagram', 'handle' => '@maninacocina', 'url' => 'https://www.instagram.com/maninacocina/']],
        ];
    }
}
