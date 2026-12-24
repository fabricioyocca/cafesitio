<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Enums\TableCallType;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Models\TableCall;
use App\Models\TableSession;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class TableCallTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
    }

    public function test_customer_calls_once_until_somebody_attends(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->post($this->tableRoute('call', $guest), ['type' => 'waiter'])->assertRedirect();
        $this->post($this->tableRoute('call', $guest), ['type' => 'waiter']);

        $call = TableCall::query()->sole();
        $this->assertSame([$guest->id, TableCallType::Waiter], [$call->table_guest_id, $call->type]);
        $this->get($this->tableRoute('menu', $guest))->assertSee(['Ya avisamos: el mozo va para tu mesa.', 'Pedir la cuenta']);

        $call->update(['attended_at' => now()]);
        $this->post($this->tableRoute('call', $guest), ['type' => 'waiter']);
        $this->assertDatabaseCount('table_calls', 2);
    }

    public function test_only_customers_at_the_table_can_call(): void
    {
        $session = TableSession::factory()->create();

        $this->post(route('table.call', ['table' => $session->table->token]), ['type' => 'waiter'])
            ->assertRedirect(route('table.menu', ['table' => $session->table->token]));

        $guest = $this->actingAsNewGuest();
        $this->post($this->tableRoute('call', $guest), ['type' => 'policía'])->assertSessionHasErrors('type');
        $this->assertDatabaseEmpty('table_calls');
    }

    public function test_customer_says_how_they_will_pay_when_asking_for_the_bill(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->post($this->tableRoute('call', $guest), ['type' => 'bill', 'payment_method' => 'cash', 'cash_amount' => 20000])->assertSessionHasNoErrors();

        $this->actingAsStaff(StaffRole::Waiter);
        Livewire::test(TablesBoard::class)->assertSee("pide la cuenta · Efectivo · paga con $\u{00A0}20.000");
    }

    public function test_cash_amount_is_ignored_for_other_methods_and_must_be_valid(): void
    {
        $guest = $this->actingAsNewGuest();

        $this->post($this->tableRoute('call', $guest), ['type' => 'bill', 'payment_method' => 'cash', 'cash_amount' => '20.000,50'])->assertSessionHasErrors('cash_amount');
        $this->post($this->tableRoute('call', $guest), ['type' => 'bill', 'payment_method' => 'mercado_pago'])->assertSessionHasErrors('payment_method');
        $this->post($this->tableRoute('call', $guest), ['type' => 'bill', 'payment_method' => 'card', 'cash_amount' => 20000])->assertSessionHasNoErrors();

        $this->assertNull(TableCall::query()->sole()->cash_amount);
    }

    public function test_waiter_hears_the_call_and_attends_it(): void
    {
        $waiter = $this->actingAsStaff(StaffRole::Waiter);
        $tables = Livewire::test(TablesBoard::class);
        $orders = Livewire::test(OrdersBoard::class);
        $call = $this->pendingCall();

        $orders->call('checkForOrders')->assertDispatched('order-alert')->assertSee('pide la cuenta');
        $tables->call('refreshBoard')->assertDispatched('order-alert')->assertSee('pide la cuenta')
            ->call('refreshBoard')->assertNotDispatched('order-alert')
            ->call('attendCall', $call->id)->assertDontSee('pide la cuenta');

        $this->assertSame($waiter->id, $call->refresh()->attended_by);
    }

    public function test_calls_do_not_disturb_the_kitchen(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        $orders = Livewire::test(OrdersBoard::class);
        $this->pendingCall();

        $orders->call('checkForOrders')->assertNotDispatched('order-alert')->assertDontSee('pide la cuenta');
    }

    public function test_calls_from_closed_tables_disappear(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $this->pendingCall()->session->update(['is_open' => null]);

        Livewire::test(TablesBoard::class)->assertDontSee('pide la cuenta');
    }

    private function pendingCall(): TableCall
    {
        $guest = $this->actingAsNewGuest();

        return TableCall::query()->create(['table_session_id' => $guest->table_session_id, 'table_guest_id' => $guest->id, 'type' => TableCallType::Bill]);
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }
}
