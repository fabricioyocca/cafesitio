<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableCart;
use App\Services\TableSessionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class TableOrderTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    public function test_sending_the_cart_creates_an_order_with_a_copy_of_the_menu(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create(['name' => 'Tostado', 'price' => 5000]);
        $tomato = ProductOption::factory()->for($product)->create(['name' => 'Tomate']);
        $ham = ProductOption::factory()->for($product)->extra(1500)->create(['name' => 'Extra jamón']);
        app(TableCart::class)->add($guest, $product, 2, [$tomato->id, $ham->id], 'Bien tostado');

        $this->send($guest, 1300000)->assertRedirect($this->tableRoute('cart', $guest))->assertSessionHas('order_placed');

        $order = Order::query()->sole();
        $this->assertSame($guest->id, $order->table_guest_id);
        $this->assertSame(OrderStatus::New, $order->status);
        $this->assertSame('13000.00', $order->total);
        $item = $order->items->sole();
        $this->assertSame(['Tostado', 2, '6500.00', 'Bien tostado'], [$item->name, $item->quantity, $item->unit_price, $item->note]);
        $this->assertSame(['Tomate'], $item->removed_ingredients);
        $this->assertSame([['name' => 'Extra jamón', 'price' => '1500.00']], $item->extras);
        $this->assertSame([], $guest->refresh()->cart);
    }

    public function test_order_is_not_created_when_the_price_changed(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create(['price' => 5000]);
        app(TableCart::class)->add($guest, $product, 1, [], null);
        $product->update(['price' => 6000]);

        $this->send($guest, 500000)->assertSessionHas('order_error');

        $this->assertDatabaseEmpty('orders');
        $this->assertCount(1, $guest->refresh()->cart);
    }

    public function test_total_sent_by_the_browser_cannot_lower_the_price(): void
    {
        $guest = $this->actingAsNewGuest();
        app(TableCart::class)->add($guest, Product::factory()->create(['price' => 5000]), 1, [], null);

        $this->send($guest, 1)->assertSessionHas('order_error');

        $this->assertDatabaseEmpty('orders');
    }

    public function test_order_is_not_created_when_a_free_line_is_no_longer_available(): void
    {
        $guest = $this->actingAsNewGuest();
        $free = Product::factory()->create(['price' => 0]);
        app(TableCart::class)->add($guest, $free, 1, [], null);
        $free->update(['is_active' => false]);

        $this->send($guest, 0)->assertSessionHas('order_error');

        $this->assertDatabaseEmpty('orders');
    }

    public function test_sending_twice_creates_only_one_order(): void
    {
        $guest = $this->actingAsNewGuest();
        app(TableCart::class)->add($guest, Product::factory()->create(['price' => 5000]), 1, [], null);

        $this->send($guest, 500000);
        $this->send($guest, 500000);

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_numbers_are_consecutive_and_start_again_with_the_local_day(): void
    {
        $guest = $this->actingAsNewGuest();
        $product = Product::factory()->create(['price' => 1000]);

        // 01:00 UTC on the 24th is still the 23rd at 22:00 in Buenos Aires.
        foreach (['2026-12-23 15:00', '2026-12-24 01:00', '2026-12-24 15:00'] as $moment) {
            $this->travelTo($moment);
            app(TableCart::class)->add($guest, $product, 1, [], null);
            $this->send($guest, 100000);
        }

        $this->assertSame(['#001', '#002', '#001'], Order::query()->orderBy('id')->get()->map->displayNumber()->all());
    }

    public function test_guest_only_sees_their_own_orders_even_at_the_same_table(): void
    {
        $session = TableSession::factory()->create();
        $bruno = TableGuest::factory()->for($session, 'session')->create(['name' => 'Bruno', 'cart' => []]);
        $this->orderFor($bruno, 'Milanesa de Bruno');
        app(TableCart::class)->add($bruno, Product::factory()->create(['name' => 'Flan de Bruno']), 1, [], null);
        $ana = $this->actingAsNewGuest($session);
        $this->orderFor($ana, 'Ensalada de Ana');

        $response = $this->get($this->tableRoute('cart', $ana));

        $response->assertSee('Ensalada de Ana');
        $response->assertDontSee('Bruno');
    }

    public function test_guest_cannot_change_the_cart_of_someone_else(): void
    {
        $session = TableSession::factory()->create();
        $bruno = TableGuest::factory()->for($session, 'session')->create();
        app(TableCart::class)->add($bruno, Product::factory()->create(), 1, [], null);
        $line = $bruno->refresh()->cart[0]['key'];
        $ana = $this->actingAsNewGuest($session);

        $this->patch($this->tableRoute('cart.update', $ana, ['line' => $line]), ['quantity' => 9]);
        $this->delete($this->tableRoute('cart.destroy', $ana, ['line' => $line]));

        $this->assertSame(1, $bruno->refresh()->cart[0]['quantity']);
    }

    public function test_guest_of_one_table_cannot_use_another(): void
    {
        $this->actingAsNewGuest();
        $otherTable = TableSession::factory()->create()->table;

        $this->assertRequiresJoining($otherTable);
    }

    public function test_visitor_without_a_tab_cannot_order(): void
    {
        $this->assertRequiresJoining(TableSession::factory()->create()->table);
    }

    public function test_access_ends_when_the_table_is_closed_and_does_not_return_with_the_next_customers(): void
    {
        $guest = $this->actingAsNewGuest();
        $table = $guest->session->table;
        $sessions = app(TableSessionManager::class);

        $sessions->close($guest->session, User::factory()->admin()->create());
        $this->assertRequiresJoining($table);

        $sessions->open($table);
        $this->assertRequiresJoining($table);
    }

    private function assertRequiresJoining(DiningTable $table): void
    {
        $product = Product::factory()->create();

        $this->get(route('table.cart', ['table' => $table->token]))->assertRedirect($table->menuUrl());
        $this->get(route('table.product', ['table' => $table->token, 'product' => $product]))->assertRedirect($table->menuUrl());
        $this->post(route('table.cart.store', ['table' => $table->token, 'product' => $product]), ['quantity' => 1])->assertRedirect($table->menuUrl());
        $this->post(route('table.order.store', ['table' => $table->token]), ['seen_total' => 0])->assertRedirect($table->menuUrl());
        $this->assertDatabaseEmpty('orders');
    }

    private function send(TableGuest $guest, int $seenTotal)
    {
        return $this->post($this->tableRoute('order.store', $guest), ['seen_total' => $seenTotal]);
    }

    private function orderFor(TableGuest $guest, string $productName): void
    {
        OrderItem::factory()->for(Order::factory()->for($guest, 'guest'))->create(['name' => $productName]);
    }
}
