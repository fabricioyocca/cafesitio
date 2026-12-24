<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database. The administrator is created with
     * `php artisan make:admin-user`, never by a seeder.
     */
    public function run(): void
    {
        $this->call([
            SiteContentSeeder::class,
            ProductOptionSeeder::class,
            BranchSeeder::class,
            DiningTableSeeder::class,
        ]);
    }
}
