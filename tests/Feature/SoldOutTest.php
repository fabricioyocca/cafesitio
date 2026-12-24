<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Enums\TakeawayMode;
use App\Filament\Orders\Pages\AvailabilityBoard;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlinePayments;
use App\Services\TableCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\Feature\Concerns\InteractsWithTakeaways;
use Tests\TestCase;

class SoldOutTest extends TestCase
{
    use InteractsWithTables, InteractsWithTakeaways, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelToAnOpenMorning();
        $this->enterOrdersPanel();
        URL::defaults(['branch' => $this->branch()->slug]);
    }

    public function test_kitchen_marks_a_product_as_sold_out_and_it_comes_back_the_next_day(): void
    {
        $product = Product::factory()->create();
        $guest = $this->actingAsNewGuest();
        $this->actingAs(User::factory()->withRole(StaffRole::Kitchen)->create());
        $this->get($this->tableRoute('menu', $guest))->assertSee($this->tableRoute('product', $guest, ['product' => $product]));

        Livewire::test(AvailabilityBoard::class)->call('setSoldOut', $product->id, true)->assertSee('Volver a vender');

        $this->get($this->tableRoute('menu', $guest))->assertSee('Agotado por hoy')->assertDontSee($this->tableRoute('product', $guest, ['product' => $product]));
        $this->get(route('menu'))->assertSee('Agotado por hoy');

        $this->travelTo($this->at('2026-03-05 00:01'));
        $this->get(route('menu'))->assertDontSee('Agotado por hoy');
        $this->assertFalse($product->refresh()->isSoldOut());
    }

    public function test_staff_can_undo_it(): void
    {
        $product = Product::factory()->create(['sold_out_on' => Product::today()]);
        $this->actingAs(User::factory()->withRole(StaffRole::Waiter)->create());

        Livewire::test(AvailabilityBoard::class)->call('setSoldOut', $product->id, false);

        $this->assertNull($product->refresh()->sold_out_on);
    }

    public function test_sold_out_product_cannot_be_ordered_from_the_table(): void
    {
        $product = Product::factory()->create();
        $guest = $this->actingAsNewGuest();
        $this->post($this->tableRoute('cart.store', $guest, ['product' => $product]), ['quantity' => 1]);
        $product->update(['sold_out_on' => Product::today()]);

        $this->post($this->tableRoute('cart.store', $guest, ['product' => $product]), ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->get($this->tableRoute('product', $guest, ['product' => $product]))->assertSee('Se agotó por hoy');

        $this->assertCount(1, $guest->refresh()->cart);
        $this->assertTrue(app(TableCart::class)->lines($guest)->isEmpty());
    }

    public function test_what_is_made_on_request_can_still_be_asked_for(): void
    {
        $cake = Product::factory()->create(['takeaway_mode' => TakeawayMode::OnRequest, 'sold_out_on' => Product::today()]);
        $coffee = Product::factory()->create(['sold_out_on' => Product::today()]);

        $this->get(route('takeaway.menu'))->assertSee(route('takeaway.product', ['product' => $cake]));
        $this->post(route('takeaway.cart.store', ['product' => $cake]), ['quantity' => 1])->assertSessionHasNoErrors();
        $this->post(route('takeaway.cart.store', ['product' => $coffee]), ['quantity' => 1])->assertSessionHasErrors('quantity');
    }

    public function test_takeaway_is_not_charged_when_something_ran_out(): void
    {
        config(['services.mercadopago.access_token' => 'token-de-prueba']);
        Http::preventStrayRequests();
        $order = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment);
        $product = Product::factory()->create(['name' => 'Medialuna', 'sold_out_on' => Product::today()]);
        OrderItem::factory()->for($order)->create(['product_id' => $product->id]);

        $this->expectExceptionMessage('Medialuna se agotó por hoy.');

        app(OnlinePayments::class)->startTakeaway($order->takeaway, 0, 500000);
    }
}
