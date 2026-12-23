<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductOption;
use App\Models\TableGuest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class TableCartTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    public function test_customised_product_appears_in_the_cart_with_its_price(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create(['name' => 'Tostado', 'price' => 5000]);
        $tomato = ProductOption::factory()->for($product)->create(['name' => 'Tomate']);
        $ham = ProductOption::factory()->for($product)->extra(1500)->create(['name' => 'Extra jamón']);
        $this->get($this->tableRoute('product', $guest, ['product' => $product]))->assertOk()->assertSeeInOrder(['Sin tomate', 'Extra jamón']);

        $this->add($guest, $product, ['quantity' => 2, 'options' => [$tomato->id, $ham->id], 'note' => 'Más jamón que huevo'])
            ->assertRedirect($guest->session->table->menuUrl()."#producto-{$product->id}");

        $this->get($this->tableRoute('cart', $guest))
            ->assertSeeInOrder(['2 × Tostado', "$\u{00A0}13.000", 'Sin tomate', 'Con extra jamón', 'Más jamón que huevo']);
    }

    public function test_option_of_another_product_is_rejected(): void
    {
        $guest = $this->actingAsNewGuest();
        $foreignOption = ProductOption::factory()->create();

        $this->add($guest, Product::factory()->create(), ['quantity' => 1, 'options' => [$foreignOption->id]])
            ->assertSessionHasErrors('options.0');

        $this->assertSame([], $guest->refresh()->cart);
    }

    #[TestWith([0])]
    #[TestWith([-3])]
    #[TestWith([11])]
    #[TestWith(['1.5'])]
    public function test_invalid_quantity_is_rejected(int|string $quantity): void
    {
        $guest = $this->actingAsNewGuest();

        $this->add($guest, Product::factory()->create(), ['quantity' => $quantity])->assertSessionHasErrors('quantity');
    }

    public function test_note_longer_than_140_characters_is_rejected(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->add($guest, Product::factory()->create(), ['quantity' => 1, 'note' => str_repeat('a', 141)])->assertSessionHasErrors('note');
    }

    public function test_note_is_escaped(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->add($guest, Product::factory()->create(), ['quantity' => 1, 'note' => '<script>alert(1)</script>']);

        $this->get($this->tableRoute('cart', $guest))->assertDontSee('<script>alert(1)</script>', false)->assertSee('<script>alert(1)</script>');
    }

    public function test_product_out_of_the_menu_returns_404(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->inactive()->create();

        $this->get($this->tableRoute('product', $guest, ['product' => $product]))->assertNotFound();
        $this->add($guest, $product, ['quantity' => 1])->assertNotFound();
    }

    public function test_cart_has_a_maximum_number_of_lines(): void
    {
        config(['ordering.max_cart_lines' => 1]);
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create();
        $this->add($guest, $product, ['quantity' => 1]);

        $this->add($guest, $product, ['quantity' => 1])->assertSessionHasErrors('quantity');

        $this->assertCount(1, $guest->refresh()->cart);
    }

    public function test_quantity_can_be_changed_and_lines_removed(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create();
        $this->add($guest, $product, ['quantity' => 1]);
        $line = $guest->refresh()->cart[0]['key'];

        $this->patch($this->tableRoute('cart.update', $guest, ['line' => $line]), ['quantity' => 3]);
        $this->assertSame(3, $guest->refresh()->cart[0]['quantity']);

        $this->delete($this->tableRoute('cart.destroy', $guest, ['line' => $line]));
        $this->assertSame([], $guest->refresh()->cart);
    }

    public function test_line_is_dropped_with_a_notice_when_a_chosen_option_no_longer_exists(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create();
        $option = ProductOption::factory()->for($product)->create();
        $this->add($guest, $product, ['quantity' => 1, 'options' => [$option->id]]);
        $option->delete();

        $this->get($this->tableRoute('cart', $guest))->assertSee('Sacamos de tu pedido algo que ya no está disponible');

        $this->assertSame([], $guest->refresh()->cart);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function add(TableGuest $guest, Product $product, array $data)
    {
        return $this->post($this->tableRoute('cart.store', $guest, ['product' => $product]), $data);
    }
}
