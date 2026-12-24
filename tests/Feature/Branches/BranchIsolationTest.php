<?php

namespace Tests\Feature\Branches;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StaffRole;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Filament\Orders\Pages\PaymentsBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Filament\Orders\Pages\TakeawaysBoard;
use App\Models\Branch;
use App\Models\CashRegister;
use App\Models\DiningTable;
use App\Models\OnlineCheckout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\Takeaway;
use App\Models\User;
use App\Services\CashDesk;
use App\Services\OnlinePayments;
use App\Services\OrderPlacer;
use App\Services\OrderWorkflow;
use App\Services\PaymentRecorder;
use App\Services\TableCart;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Somebody of one branch tries to see or change what belongs to another.
 */
class BranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Branch $own;

    private Branch $other;

    protected function setUp(): void
    {
        parent::setUp();

        [$this->own, $this->other] = Branch::factory(2)->create();
    }

    public function test_screens_only_show_their_branch(): void
    {
        $ownTable = DiningTable::factory()->for($this->own)->create(['number' => 11, 'sector' => 'Salón propio']);
        $otherTable = DiningTable::factory()->for($this->other)->create(['number' => 22, 'sector' => 'Salón ajeno']);
        foreach ([$ownTable, $otherTable] as $table) {
            $guest = TableGuest::factory()->for(TableSession::factory()->for($table, 'table'), 'session')->create();
            Order::factory()->for($guest, 'guest')->create();
            Payment::factory()->for($guest->session, 'session')->create();
            Takeaway::factory()->for($table->branch)->has(Order::factory()->state(['table_guest_id' => null, 'number' => null, 'takeaway_mode' => 'on_request', 'status' => OrderStatus::Requested, 'pickup_at' => now()->addDays(2)]))->create(['name' => "Cliente {$table->number}"]);
        }
        $this->actingAsStaff(StaffRole::Manager);

        Livewire::test(OrdersBoard::class)->assertSee('Mesa 11')->assertDontSee('Mesa 22');
        Livewire::test(TablesBoard::class)->assertSee('Salón propio')->assertDontSee('Salón ajeno');
        Livewire::test(PaymentsBoard::class)->assertSee('Mesa 11')->assertDontSee('Mesa 22');
        Livewire::test(TakeawaysBoard::class)->assertSee('Cliente 11')->assertDontSee('Cliente 22');
    }

    public function test_order_of_another_branch_cannot_be_changed_from_the_screen(): void
    {
        $order = $this->orderAt($this->other);
        $this->actingAsStaff(StaffRole::Manager);

        rescue(fn () => Livewire::test(OrdersBoard::class)->call('move', $order->id, 'new', 'preparing'), report: false);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => OrderStatus::New]);
    }

    public function test_table_of_another_branch_cannot_be_charged_or_released_from_the_screen(): void
    {
        CashRegister::factory()->for($this->own)->create();
        CashRegister::factory()->for($this->other)->create();
        $order = $this->orderAt($this->other);
        $session = $order->guest->session;
        $this->actingAsStaff(StaffRole::Manager);

        // Not finding it or having the action hidden are both fine: what matters is that nothing changes.
        foreach (['chargeTable', 'releaseTable', 'closeTable'] as $action) {
            rescue(fn () => Livewire::test(TablesBoard::class)->callAction(TestAction::make($action)->arguments(['table' => $session->dining_table_id])), report: false);
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_id' => null]);
        $this->assertDatabaseHas('table_sessions', ['id' => $session->id, 'is_open' => true]);
        $this->assertDatabaseEmpty('payments');
    }

    /**
     * Even with the record in hand, the services look at where the person works.
     */
    public function test_services_reject_people_from_another_branch(): void
    {
        $order = $this->orderAt($this->other);
        $payment = Payment::factory()->for($order->guest->session, 'session')->create();
        $session = $order->guest->session;
        $manager = $this->actingAsStaff(StaffRole::Manager);

        $this->assertThrows(fn () => app(OrderWorkflow::class)->move($order, OrderStatus::New, OrderStatus::Preparing, $manager), AuthorizationException::class);
        $this->assertThrows(fn () => app(PaymentRecorder::class)->record($session, [$order->id], PaymentMethod::Transfer, 0, $manager), AuthorizationException::class);
        $this->assertThrows(fn () => app(PaymentRecorder::class)->void($payment, 'Error', $manager), AuthorizationException::class);
        $this->assertFalse($payment->refresh()->isVoided());
    }

    public function test_ticket_only_opens_in_the_branch_of_the_payment(): void
    {
        $payment = Payment::factory()->for($this->orderAt($this->other)->guest->session, 'session')->create();
        $this->other->update(['address' => 'Alvear 550']);
        $cashier = User::factory()->withRole(StaffRole::Cashier, $this->own)->create();

        $this->actingAs($cashier)->get($this->ordersUrl("cobros/{$payment->id}/ticket", $this->own))->assertNotFound();
        $this->get($this->ordersUrl("cobros/{$payment->id}/ticket", $this->other))->assertNotFound();
        $this->actingAs(User::factory()->withRole(StaffRole::Cashier, $this->other)->create())
            ->get($this->ordersUrl("cobros/{$payment->id}/ticket", $this->other))
            ->assertOk()
            ->assertSee('Alvear 550');
    }

    public function test_qr_codes_of_another_branch_cannot_be_printed(): void
    {
        $table = DiningTable::factory()->for($this->other)->create(['number' => 22]);
        DiningTable::factory()->for($this->own)->create(['number' => 11]);
        $this->actingAs(User::factory()->withRole(StaffRole::Manager, $this->own)->create());

        $this->get($this->ordersUrl("qr/mesas/{$table->id}", $this->own))->assertNotFound();
        $this->get($this->ordersUrl('qr/mesas', $this->own))->assertOk()->assertSee('Mesa 11')->assertDontSee('Mesa 22');
        $this->actingAs(User::factory()->withRole(StaffRole::Cashier, $this->own)->create())->get($this->ordersUrl('qr/mesas', $this->own))->assertForbidden();
    }

    public function test_each_branch_has_its_own_cash_register(): void
    {
        $otherOrder = $this->orderAt($this->other, 5000);
        $ownOrder = $this->orderAt($this->own, 3000);
        $owner = User::factory()->admin()->create();
        $desk = app(CashDesk::class);

        $this->enterOrdersPanel($this->own);
        $ownRegister = $desk->open(100000, $owner);
        $this->enterOrdersPanel($this->other);
        $otherRegister = $desk->open(200000, $owner);
        app(PaymentRecorder::class)->record($otherOrder->guest->session, [$otherOrder->id], PaymentMethod::Cash, 0, $owner);
        $this->enterOrdersPanel($this->own);
        app(PaymentRecorder::class)->record($ownOrder->guest->session, [$ownOrder->id], PaymentMethod::Cash, 0, $owner);

        $this->assertSame([$this->own->id, $this->other->id], [$ownRegister->branch_id, $otherRegister->branch_id]);
        $this->assertSame($ownRegister->id, Payment::query()->withoutGlobalScope('branch')->where('branch_id', $this->own->id)->sole()->cash_register_id);
        $this->assertSame($otherRegister->id, Payment::query()->withoutGlobalScope('branch')->where('branch_id', $this->other->id)->sole()->cash_register_id);
    }

    public function test_order_numbers_start_from_one_in_each_branch(): void
    {
        $product = Product::factory()->create(['price' => 4000]);
        $place = function (Branch $branch) use ($product): Order {
            $guest = TableGuest::factory()->for(TableSession::factory()->for(DiningTable::factory()->for($branch), 'table'), 'session')->create();
            app(TableCart::class)->add($guest, $product, 1, [], null);

            return app(OrderPlacer::class)->place($guest->refresh(), 400000);
        };

        $orders = [$place($this->own), $place($this->own), $place($this->other)];

        $this->assertSame([1, 2, 1], array_column($orders, 'number'));
        $this->assertSame([$this->own->id, $this->own->id, $this->other->id], array_column($orders, 'branch_id'));
    }

    /**
     * The screen of any branch asks Mercado Pago about the payments of all of them.
     */
    public function test_online_payment_is_recorded_in_the_branch_where_it_was_started(): void
    {
        config(['services.mercadopago.access_token' => 'token-de-prueba']);
        $order = $this->orderAt($this->other, 7000);
        $checkout = OnlineCheckout::factory()->for($order->guest, 'guest')->create(['order_ids' => [$order->id], 'amount' => 7000]);
        Http::fake(['*' => Http::response(['results' => [[
            'id' => 991, 'status' => 'approved', 'external_reference' => $checkout->reference, 'transaction_amount' => 7000, 'currency_id' => 'ARS', 'live_mode' => false,
        ]]])]);
        $this->enterOrdersPanel($this->own);

        app(OnlinePayments::class)->checkRecent();

        $payment = Payment::query()->withoutGlobalScope('branch')->sole();
        $this->assertSame($this->other->id, $payment->branch_id);
        $this->assertSame($payment->id, Order::query()->withoutGlobalScope('branch')->sole()->payment_id);
    }

    public function test_nothing_is_shown_in_the_panel_without_a_branch(): void
    {
        $this->orderAt($this->own);
        $this->enterOrdersPanel($this->own);
        Filament::setServingStatus();
        $this->assertSame(1, Order::query()->count());

        Filament::setTenant(null);

        $this->assertSame(0, Order::query()->count());
    }

    private function orderAt(Branch $branch, int $total = 4000): Order
    {
        $guest = TableGuest::factory()->for(TableSession::factory()->for(DiningTable::factory()->for($branch), 'table'), 'session')->create();

        return Order::factory()->for($guest, 'guest')->create(['total' => $total]);
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role, $this->own)->create();
        $this->actingAs($user);
        $this->enterOrdersPanel($this->own);

        return $user;
    }
}
