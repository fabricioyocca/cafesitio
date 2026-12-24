<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Support\DefaultContent;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

class BranchSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Create the first branch, so the site works before anybody enters the panel.
     */
    public function run(): void
    {
        if (Branch::query()->exists()) {
            return;
        }

        Branch::query()->create([
            'name' => 'Pje. Diego de Rojas',
            'slug' => 'diego-de-rojas',
            'is_public' => true,
            ...Arr::only(DefaultContent::settings(), ['address', 'city', 'phone', 'whatsapp', 'map_query']),
        ]);
    }
}
