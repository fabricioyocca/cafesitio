<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Database\Seeder;

/**
 * Example ingredients and extras for the initial menu. It does nothing once any option exists.
 */
class ProductOptionSeeder extends Seeder
{
    /** @var array<string, array{removable: list<string>, extras: array<string, int>}> */
    private const OPTIONS = [
        'Flat white' => ['removable' => [], 'extras' => ['Leche de almendras' => 800, 'Shot extra de café' => 900]],
        'Bagels de semillas' => ['removable' => ['Queso crema', 'Manteca'], 'extras' => ['Palta' => 1800]],
        'Desayuno Manina' => ['removable' => ['Jamón cocido', 'Palta', 'Tomate'], 'extras' => ['Extra jamón' => 1500, 'Huevo adicional' => 1200]],
        'Brownie en sartén' => ['removable' => ['Helado', 'Salsa de chocolate'], 'extras' => ['Bocha extra de helado' => 1600]],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (ProductOption::query()->exists()) {
            return;
        }

        foreach (self::OPTIONS as $productName => $options) {
            $product = Product::query()->firstWhere('name', $productName);

            foreach ($options['removable'] as $index => $name) {
                $product?->removableIngredients()->create(['name' => $name, 'sort_order' => $index]);
            }

            foreach (array_keys($options['extras']) as $index => $name) {
                $product?->extras()->create(['name' => $name, 'price' => $options['extras'][$name], 'sort_order' => $index]);
            }
        }
    }
}
