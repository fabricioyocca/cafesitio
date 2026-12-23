<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OrdersBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
    }

    public function test_ticket_shows_the_table_the_customer_and_the_changes(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        $table = DiningTable::factory()->create(['number' => 5, 'sector' => 'Vereda']);
        $guest = TableGuest::factory()->for(TableSession::factory()->for($table, 'table'), 'session')->create(['name' => 'Ana']);
        OrderItem::factory()->for(Order::factory()->for($guest, 'guest')->create(['number' => 42]))->create([
            'name' => 'Tostado',
            'quantity' => 2,
            'removed_ingredients' => ['Tomate'],
            'extras' => [['name' => 'Extra jamón', 'price' => '1500.00']],
            'note' => 'Más jamón que huevo <b>ya</b>',
        ]);

        Livewire::test(OrdersBoard::class)
            ->assertSeeInOrder(['Mesa 5', 'Vereda', 'Ana', '#042', 'Tostado', 'SIN Tomate', 'CON Extra jamón'])
            ->assertSeeHtml('Más jamón que huevo &lt;b&gt;ya&lt;/b&gt;');
    }

    public function test_finished_orders_leave_the_board(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        Order::factory()->create(['number' => 1, 'status' => OrderStatus::Ready]);
        Order::factory()->create(['number' => 2, 'status' => OrderStatus::Delivered]);
        Order::factory()->create(['number' => 3, 'status' => OrderStatus::Cancelled]);

        Livewire::test(OrdersBoard::class)->assertSee('#001')->assertDontSee('#002')->assertDontSee('#003');
    }

    /**
     * @return array<string, array{StaffRole, OrderStatus, OrderStatus, bool}>
     */
    public static function moves(): array
    {
        return [
            'cocina empieza' => [StaffRole::Kitchen, OrderStatus::New, OrderStatus::Preparing, true],
            'cocina termina' => [StaffRole::Kitchen, OrderStatus::Preparing, OrderStatus::Ready, true],
            'cocina vuelve atrás' => [StaffRole::Kitchen, OrderStatus::Ready, OrderStatus::Preparing, true],
            'cocina no entrega' => [StaffRole::Kitchen, OrderStatus::Ready, OrderStatus::Delivered, false],
            'cocina no cancela' => [StaffRole::Kitchen, OrderStatus::New, OrderStatus::Cancelled, false],
            'mozo no prepara' => [StaffRole::Waiter, OrderStatus::New, OrderStatus::Preparing, false],
            'mozo entrega' => [StaffRole::Waiter, OrderStatus::Ready, OrderStatus::Delivered, true],
            'mozo cancela lo que no empezó' => [StaffRole::Waiter, OrderStatus::New, OrderStatus::Cancelled, true],
            'mozo no cancela lo empezado' => [StaffRole::Waiter, OrderStatus::Preparing, OrderStatus::Cancelled, false],
            'caja no prepara' => [StaffRole::Cashier, OrderStatus::New, OrderStatus::Preparing, false],
            'caja entrega' => [StaffRole::Cashier, OrderStatus::Ready, OrderStatus::Delivered, true],
            'caja cancela lo empezado' => [StaffRole::Cashier, OrderStatus::Preparing, OrderStatus::Cancelled, true],
        ];
    }

    #[DataProvider('moves')]
    public function test_each_role_only_makes_its_own_moves(StaffRole $role, OrderStatus $from, OrderStatus $to, bool $isAllowed): void
    {
        $user = $this->actingAsStaff($role);
        $order = Order::factory()->create(['status' => $from]);

        $response = Livewire::test(OrdersBoard::class)->call('move', $order->id, $from->value, $to->value);

        $isAllowed ? $response->assertOk() : $response->assertForbidden();
        $order->refresh();
        $this->assertSame($isAllowed ? $to : $from, $order->status);
        $this->assertSame($isAllowed ? $user->id : null, $order->status_changed_by);
    }

    public function test_steps_cannot_be_skipped_nor_finished_orders_reopened(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $new = Order::factory()->create();
        $cancelled = Order::factory()->create(['status' => OrderStatus::Cancelled]);

        Livewire::test(OrdersBoard::class)
            ->call('move', $new->id, 'new', 'delivered')
            ->call('move', $cancelled->id, 'cancelled', 'new');

        $this->assertSame(OrderStatus::New, $new->refresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $cancelled->refresh()->status);
    }

    public function test_outdated_screen_does_not_move_an_order_twice(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        $order = Order::factory()->create(['number' => 7, 'status' => OrderStatus::Preparing]);

        Livewire::test(OrdersBoard::class)
            ->call('move', $order->id, 'new', 'preparing')
            ->assertNotified('Otra persona ya cambió el pedido #007.');

        $this->assertSame(OrderStatus::Preparing, $order->refresh()->status);
    }

    public function test_cancelling_asks_for_confirmation(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $order = Order::factory()->create();
        $cancel = TestAction::make('cancelOrder')->arguments(['order' => $order->id, 'from' => 'new']);

        $component = Livewire::test(OrdersBoard::class)->mountAction($cancel);
        $this->assertSame(OrderStatus::New, $order->refresh()->status);

        $component->callMountedAction();
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_kitchen_hears_new_orders_once(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        Order::factory()->create();
        $board = Livewire::test(OrdersBoard::class)->call('checkForOrders')->assertNotDispatched('order-alert');

        Order::factory()->create();

        $board->call('checkForOrders')->assertDispatched('order-alert');
        $board->call('checkForOrders')->assertNotDispatched('order-alert');
    }

    public function test_waiter_hears_finished_orders_but_not_new_ones(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $board = Livewire::test(OrdersBoard::class);

        $order = Order::factory()->create();
        $board->call('checkForOrders')->assertNotDispatched('order-alert');

        $order->update(['status' => OrderStatus::Ready]);
        $board->call('checkForOrders')->assertDispatched('order-alert');
    }

    public function test_order_is_marked_as_late_after_the_limit(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        Order::factory()->create();
        Livewire::test(OrdersBoard::class)->assertDontSee('demorado');

        $this->travel(config('ordering.late_after_minutes'))->minutes();

        Livewire::test(OrdersBoard::class)->assertSee('demorado');
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }
}
