<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Exceptions\TableHasDebtException;
use App\Filament\Orders\Pages\PaymentsBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Services\TableSessionManager;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TablesBoardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
    }

    public function test_waiter_opens_a_table_and_sees_its_code(): void
    {
        $waiter = $this->actingAsStaff(StaffRole::Waiter);
        $table = DiningTable::factory()->create(['number' => 5]);

        $board = Livewire::test(TablesBoard::class)->callAction($this->action('openTable', $table));

        $session = $table->openSession()->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{4}$/', $session->code);
        $this->assertSame($waiter->id, $session->opened_by);
        $board->assertNotified("Mesa 5 abierta. Código: {$session->code}")->assertSee($session->code);
    }

    public function test_opening_an_open_table_keeps_the_current_session(): void
    {
        $session = TableSession::factory()->create();

        $this->assertTrue(app(TableSessionManager::class)->open($session->table)->is($session));
    }

    public function test_code_can_be_renewed(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $session = TableSession::factory()->create(['code' => '4821']);

        Livewire::test(TablesBoard::class)->callAction($this->action('renewCode', $session->table));

        $this->assertNotSame('4821', $session->refresh()->code);
    }

    public function test_board_shows_the_consumption_without_cancelled_orders(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $session = $this->sessionWithOrder(7000);
        Order::factory()->for($session->guests->first(), 'guest')->create(['total' => 9000, 'status' => OrderStatus::Cancelled]);

        Livewire::test(TablesBoard::class)->assertSee("$\u{00A0}7.000")->assertDontSee("$\u{00A0}16.000");
    }

    public function test_accounts_show_what_each_person_ordered(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = $this->sessionWithOrder(7000);
        $guest = $session->guests->first();
        OrderItem::factory()->for($guest->billableOrders->first())->create(['name' => 'Milanesa']);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('viewAccounts', $session->table))
            ->assertMountedActionModalSee([$guest->name, 'Milanesa', "$\u{00A0}7.000"]);
    }

    public function test_cashier_needs_a_reason_to_close_a_table_with_debt_and_it_can_be_opened_again(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $session = $this->sessionWithOrder(7000);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('closeTable', $session->table))
            ->assertMountedActionModalSee(["Falta cobrar $\u{00A0}7.000", 'hay 1 sin entregar'])
            ->callMountedAction()
            ->assertHasFormErrors(['unpaid_reason' => 'required'])
            ->setActionData(['unpaid_reason' => 'Se fueron sin pagar'])
            ->callMountedAction();

        $session->refresh();
        $this->assertNull($session->is_open);
        $this->assertNotNull($session->closed_at);
        $this->assertSame($cashier->id, $session->closed_by);
        $this->assertSame('Se fueron sin pagar', $session->unpaid_reason);
        $this->assertFalse(app(TableSessionManager::class)->open($session->table)->is($session));

        Livewire::test(PaymentsBoard::class)->assertSee(['Mesas cerradas sin cobrar', 'Se fueron sin pagar', "$\u{00A0}7.000"]);
    }

    public function test_table_is_not_closed_without_a_reason_when_an_order_arrives_at_the_last_moment(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $session = $this->sessionWithOrder(7000);

        $this->assertThrows(fn () => app(TableSessionManager::class)->close($session, $cashier), TableHasDebtException::class);
        $this->assertTrue($session->refresh()->is_open);
    }

    public function test_waiter_cannot_close_a_table_with_debt(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $session = $this->sessionWithOrder(7000);

        Livewire::test(TablesBoard::class)
            ->callAction($this->action('closeTable', $session->table), ['unpaid_reason' => 'Me lo pidieron'])
            ->assertNotified('La mesa tiene consumo sin cobrar. La tiene que cerrar caja.');

        $this->assertTrue($session->refresh()->is_open);
    }

    public function test_table_with_debt_is_not_released_even_by_the_cashier(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = $this->sessionWithOrder(7000);

        Livewire::test(TablesBoard::class)
            ->assertSee('Cerrar sin cobrar')
            ->assertDontSee('Liberar mesa')
            ->callAction($this->action('releaseTable', $session->table));

        $this->assertTrue($session->refresh()->is_open);
    }

    public function test_waiter_releases_a_paid_table(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $session = $this->sessionWithOrder(7000);
        Order::query()->update(['payment_id' => Payment::factory()->for($session, 'session')->create()->id]);

        Livewire::test(TablesBoard::class)
            ->assertSee('Liberar mesa')
            ->assertDontSee('Cerrar sin cobrar')
            ->callAction($this->action('releaseTable', $session->table));

        $this->assertNull($session->refresh()->is_open);
        $this->assertNull($session->unpaid_reason);
    }

    public function test_waiter_releases_a_table_that_ordered_nothing(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $session = TableSession::factory()->create();

        Livewire::test(TablesBoard::class)
            ->assertSee('Liberar mesa')
            ->assertDontSee('Cerrar sin cobrar')
            ->callAction($this->action('releaseTable', $session->table));

        $this->assertNull($session->refresh()->is_open);
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }

    private function action(string $name, DiningTable $table): TestAction
    {
        return TestAction::make($name)->arguments(['table' => $table->id]);
    }

    private function sessionWithOrder(int $total): TableSession
    {
        $guest = TableGuest::factory()->create();
        Order::factory()->for($guest, 'guest')->create(['total' => $total]);

        return $guest->session;
    }
}
