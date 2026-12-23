<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\ProductOption;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

class ProductOptionManagementTest extends AdminTestCase
{
    public function test_admin_can_add_ingredients_and_extras_to_a_product(): void
    {
        $undoRepeaterFake = Repeater::fake();
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'removableIngredients' => [['name' => 'Tomate'], ['name' => 'Huevo']],
                'extras' => [['name' => 'Extra jamón', 'price' => 1500]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();
        $undoRepeaterFake();

        $this->assertSame(['Tomate', 'Huevo'], $product->removableIngredients()->pluck('name')->all());
        $this->assertSame(['Extra jamón' => '1500.00'], $product->extras()->pluck('price', 'name')->all());
    }

    public function test_saving_a_product_keeps_its_existing_options(): void
    {
        $product = Product::factory()->create();
        $option = ProductOption::factory()->for($product)->create();
        $extra = ProductOption::factory()->for($product)->extra()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['name' => 'Nombre nuevo'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertModelExists($option);
        $this->assertModelExists($extra);
    }
}
