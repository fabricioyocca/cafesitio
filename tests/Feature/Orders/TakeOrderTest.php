<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Exceptions\OrderCannotBePlacedException;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Models\Order;
use App\Models\Product;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Services\OrderPlacer;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TakeOrderTest extends TestCase
{
    use RefreshDatabase;

    private TableSession $session;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
        $this->session = TableSession::factory()->create();
        $this->product = Product::factory()->create(['name' => 'Tostado', 'price' => 4000]);
    }

    public function test_waiter_orders_for_someone_without_a_phone(): void
    {
        $waiter = $this->actingAsStaff(StaffRole::Waiter);
        $without = $this->product->removableIngredients()->create(['name' => 'Tomate', 'price' => 0]);
        $extra = $this->product->extras()->create(['name' => 'Jamón', 'price' => 1000]);

        $this->takeOrder(['guest' => 'new', 'name' => 'Rosa', 'items' => [
            ['product_id' => $this->product->id, 'quantity' => 2, 'option_ids' => [$without->id, $extra->id], 'note' => 'Bien tostado'],
        ]])->assertHasNoActionErrors();

        $order = Order::query()->with(['items', 'guest'])->sole();
        $this->assertSame(['Rosa', OrderStatus::New, '10000.00', $waiter->id], [$order->guest->name, $order->refresh()->status, $order->total, $order->taken_by]);
        $this->assertSame([['Tomate'], 'Jamón', 'Bien tostado'], [$order->items[0]->removed_ingredients, $order->items[0]->extras[0]['name'], $order->items[0]->note]);
        Livewire::test(OrdersBoard::class)->assertSee(['Rosa', "Lo cargó {$waiter->name}"]);
    }

    public function test_order_can_go_to_an_existing_account_without_touching_its_cart(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $cart = [['key' => 'abc', 'product_id' => $this->product->id, 'quantity' => 1, 'option_ids' => [], 'note' => null]];
        $guest = TableGuest::factory()->for($this->session, 'session')->create(['cart' => $cart]);

        $this->takeOrder(['guest' => "guest-{$guest->id}", 'items' => [['product_id' => $this->product->id, 'quantity' => 1]]])->assertHasNoActionErrors();

        $this->assertSame($guest->id, Order::query()->sole()->table_guest_id);
        $this->assertSame($cart, $guest->refresh()->cart);
    }

    public function test_account_of_another_table_cannot_be_used(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $stranger = TableGuest::factory()->create();

        $this->takeOrder(['guest' => "guest-{$stranger->id}", 'items' => [['product_id' => $this->product->id, 'quantity' => 1]]])->assertHasActionErrors(['guest']);

        $this->assertDatabaseEmpty('orders');
    }

    public function test_sold_out_product_is_not_accepted(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();
        $this->product->update(['sold_out_on' => Product::today()]);

        $this->expectException(OrderCannotBePlacedException::class);

        app(OrderPlacer::class)->placeByStaff($this->session, null, 'Rosa', [$this->entry()], $waiter);
    }

    public function test_closed_table_does_not_accept_orders(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();
        $this->session->update(['is_open' => null]);

        $this->expectException(OrderCannotBePlacedException::class);

        app(OrderPlacer::class)->placeByStaff($this->session, null, 'Rosa', [$this->entry()], $waiter);
    }

    public function test_kitchen_does_not_take_orders(): void
    {
        $this->expectException(AuthorizationException::class);

        app(OrderPlacer::class)->placeByStaff($this->session, null, 'Rosa', [$this->entry()], User::factory()->withRole(StaffRole::Kitchen)->create());
    }

    /**
     * @return array<string, mixed>
     */
    private function entry(): array
    {
        return ['key' => 'abc', 'product_id' => $this->product->id, 'quantity' => 1, 'option_ids' => [], 'note' => null];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function takeOrder(array $data): mixed
    {
        return Livewire::test(TablesBoard::class)
            ->callAction(TestAction::make('takeOrder')->arguments(['table' => $this->session->dining_table_id]), $data);
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }
}
