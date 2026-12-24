<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\DiningTable;
use Illuminate\Database\Seeder;

/**
 * Example tables in two sectors. Running it again does not duplicate them.
 */
class DiningTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (DiningTable::query()->exists()) {
            return;
        }

        $branch = Branch::query()->orderBy('id')->firstOrFail();

        foreach (range(1, 10) as $number) {
            $table = $branch->diningTables()->make(['number' => $number, 'sector' => $number <= 6 ? 'Salón' : 'Vereda']);
            $table->regenerateToken();
        }
    }
}
