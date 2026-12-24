<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StaffRole;
use App\Exceptions\PaymentCannotBeRecordedException;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Filament\Orders\Pages\PaymentsBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Models\CashRegister;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Services\PaymentRecorder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class PaymentsTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
        CashRegister::factory()->create(['opening_amount' => 0]);
    }

    public function test_cashier_charges_the_whole_table_with_tip_and_it_shows_as_paid(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $orders = [$this->order($session, 7000), $this->order($session, 5000)];

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->assertMountedActionModalSee("Total a cobrar: $\u{00A0}12.000")
            ->setActionData(['method' => PaymentMethod::Card->value, 'tip' => 1500])
            ->assertMountedActionModalSee("Total a cobrar: $\u{00A0}13.500")
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified("Cobro registrado: $\u{00A0}13.500")
            ->assertSee('✓ Pagada')
            ->assertDontSee('Cobrar');

        $payment = Payment::query()->sole();
        $this->assertSame(['12000.00', '1500.00'], [$payment->amount, $payment->tip]);
        $this->assertSame(PaymentMethod::Card, $payment->method);
        $this->assertSame($cashier->id, $payment->received_by);
        $this->assertSame([$payment->id, $payment->id], array_map(fn (Order $order): ?int => $order->refresh()->payment_id, $orders));
    }

    public function test_one_person_can_pay_and_the_rest_stays_as_debt(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $paid = $this->order($session, 7000);
        $unpaid = $this->order($session, 5000);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->setActionData(['guests' => [$paid->table_guest_id], 'method' => PaymentMethod::Cash->value])
            ->callMountedAction()
            ->assertSee(['Abierta', "$\u{00A0}7.000", "$\u{00A0}5.000"]);

        $this->assertTrue($paid->refresh()->isPaid());
        $this->assertFalse($unpaid->refresh()->isPaid());
        $this->assertSame('7000.00', Payment::query()->sole()->amount);
    }

    public function test_cash_payment_shows_and_keeps_the_change(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $this->order($session, 12600);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->setActionData(['method' => 'cash', 'cash_received' => 15000])
            ->assertMountedActionModalSee("Vuelto: $\u{00A0}2.400")
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $payment = Payment::query()->sole();
        $this->assertSame(['12600.00', 240000], [$payment->amount, $payment->changeCents()]);
        $this->assertSame(1260000, CashRegister::query()->sole()->expectedCents());
        $this->get(route('filament.pedidos.payments.ticket', $payment))->assertSeeInOrder(['Entregó en efectivo', "$\u{00A0}15.000", 'Vuelto', "$\u{00A0}2.400"]);
    }

    public function test_one_account_is_paid_with_several_methods_and_only_the_cash_goes_to_the_register(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $order = $this->order($session, 10000);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->setActionData(['tip' => 1000, 'method' => 'split', 'split_cash' => 4000])
            ->assertMountedActionModalSee("Falta repartir $\u{00A0}7.000")
            ->setActionData(['split_transfer' => 7000, 'cash_received' => 5000])
            ->assertMountedActionModalSee(['Está todo repartido.', "Vuelto: $\u{00A0}1.000"])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertNotified("Cobro registrado: $\u{00A0}11.000");

        [$cash, $transfer] = Payment::query()->orderBy('id')->get()->all();
        $this->assertSame(['4000.00', '0.00', '5000.00'], [$cash->amount, $cash->tip, $cash->cash_received]);
        $this->assertSame(['6000.00', '1000.00', $cash->id], [$transfer->amount, $transfer->tip, $transfer->split_of]);
        $this->assertSame($cash->id, $order->refresh()->payment_id);
        $this->assertSame(400000, CashRegister::query()->sole()->expectedCents());
        $this->get(route('filament.pedidos.payments.ticket', $transfer))
            ->assertSeeInOrder(['Total', "$\u{00A0}11.000", 'Efectivo', "$\u{00A0}4.000", 'Transferencia', "$\u{00A0}7.000"]);
    }

    public function test_voiding_one_part_voids_the_whole_split_payment(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->order(TableSession::factory()->create(), 7000);
        $main = app(PaymentRecorder::class)->record($order->guest->session, [$order->id], ['cash' => 300000, 'card' => 400000], 0, $cashier);

        $this->assertTrue(app(PaymentRecorder::class)->void($main->otherParts()->sole(), 'Error', $cashier));

        $this->assertSame(0, Payment::query()->whereNull('voided_at')->count());
        $this->assertFalse($order->refresh()->isPaid());
        $this->assertSame(0, CashRegister::query()->sole()->expectedCents());
    }

    /**
     * @param  array<string, int>  $payWith
     */
    #[TestWith([['cash' => 300000, 'card' => 300000]])]
    #[TestWith([['cash' => 800000, 'card' => -100000]])]
    #[TestWith([['cash' => 700000], 600000])]
    public function test_amounts_that_do_not_match_the_total_are_not_recorded(array $payWith, ?int $cashReceivedCents = null): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->order(TableSession::factory()->create(), 7000);

        $this->assertThrows(
            fn () => app(PaymentRecorder::class)->record($order->guest->session, [$order->id], $payWith, 0, $cashier, $cashReceivedCents),
            PaymentCannotBeRecordedException::class,
        );
        $this->assertDatabaseEmpty('payments');
    }

    public function test_cash_needs_an_open_register_but_other_methods_do_not(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        CashRegister::query()->update(['is_open' => null]);
        $session = TableSession::factory()->create();
        $this->order($session, 7000);

        $board = Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->setActionData(['method' => 'cash'])
            ->assertMountedActionModalSee('La caja está cerrada.')
            ->callMountedAction()
            ->assertNotified('La caja está cerrada. Abrila en la sección Caja para cobrar en efectivo.');
        $this->assertDatabaseEmpty('payments');

        $board->setActionData(['method' => 'card'])->callMountedAction();
        $this->assertSame(PaymentMethod::Card, Payment::query()->sole()->method);
    }

    public function test_an_order_that_arrives_while_charging_is_not_included(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $order = $this->order($session, 7000);

        $board = Livewire::test(TablesBoard::class)->mountAction($this->action('chargeTable', $session->table));
        $late = Order::factory()->for($order->guest, 'guest')->create(['total' => 3000]);
        $board->setActionData(['method' => PaymentMethod::Cash->value])->callMountedAction();

        $this->assertSame('7000.00', Payment::query()->sole()->amount);
        $this->assertFalse($late->refresh()->isPaid());
    }

    public function test_nothing_is_recorded_when_an_order_was_cancelled_while_charging(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $order = $this->order($session, 7000);

        $board = Livewire::test(TablesBoard::class)->mountAction($this->action('chargeTable', $session->table));
        $order->update(['status' => OrderStatus::Cancelled]);
        $board->setActionData(['method' => PaymentMethod::Cash->value])
            ->callMountedAction()
            ->assertNotified('La cuenta cambió mientras cobrabas. Volvé a abrir el cobro para ver el total actual.');

        $this->assertDatabaseEmpty('payments');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[TestWith([['method' => null], 'method'])]
    #[TestWith([['method' => 'cash', 'tip' => -100], 'tip'])]
    #[TestWith([['method' => 'cash', 'tip' => '1.500'], 'tip'])]
    #[TestWith([['method' => 'cash', 'guests' => []], 'guests'])]
    #[TestWith([['method' => 'cash', 'cash_received' => 6999], 'cash_received'])]
    #[TestWith([['method' => 'split', 'split_cash' => 3000, 'split_card' => 3000], 'method'])]
    public function test_invalid_payment_is_rejected(array $data, string $field): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $session = TableSession::factory()->create();
        $this->order($session, 7000);

        Livewire::test(TablesBoard::class)
            ->mountAction($this->action('chargeTable', $session->table))
            ->setActionData($data)
            ->callMountedAction()
            ->assertHasFormErrors([$field]);

        $this->assertDatabaseEmpty('payments');
    }

    public function test_the_same_order_cannot_be_paid_twice(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->order(TableSession::factory()->create(), 7000);
        $record = fn (): Payment => app(PaymentRecorder::class)->record($order->guest->session, [$order->id], PaymentMethod::Cash, 0, $cashier);
        $record();

        $this->assertThrows($record, PaymentCannotBeRecordedException::class);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_orders_of_another_table_cannot_be_included(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $foreign = $this->order(TableSession::factory()->create(), 7000);

        $this->assertThrows(
            fn () => app(PaymentRecorder::class)->record(TableSession::factory()->create(), [$foreign->id], PaymentMethod::Cash, 0, $cashier),
            PaymentCannotBeRecordedException::class,
        );
        $this->assertFalse($foreign->refresh()->isPaid());
    }

    #[TestWith([StaffRole::Waiter])]
    #[TestWith([StaffRole::Kitchen])]
    public function test_only_the_cashier_handles_money(StaffRole $role): void
    {
        $user = $this->actingAsStaff($role);
        $order = $this->order(TableSession::factory()->create(), 7000);
        $payment = Payment::factory()->create();

        $this->get('/pedidos/cobros')->assertForbidden();
        $this->assertThrows(fn () => app(PaymentRecorder::class)->record($order->guest->session, [$order->id], PaymentMethod::Cash, 0, $user), AuthorizationException::class);
        $this->assertThrows(fn () => app(PaymentRecorder::class)->void($payment, 'Error', $user), AuthorizationException::class);
        $this->assertFalse($payment->refresh()->isVoided());
    }

    public function test_waiter_sees_the_debt_but_not_the_charge_button(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $this->order(TableSession::factory()->create(), 7000);

        Livewire::test(TablesBoard::class)->assertSee('Falta cobrar')->assertDontSeeHtml('chargeTable');
    }

    public function test_voiding_a_payment_leaves_the_debt_again_and_keeps_the_record(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->order(TableSession::factory()->create(), 7000);
        $payment = app(PaymentRecorder::class)->record($order->guest->session, [$order->id], PaymentMethod::Cash, 0, $cashier);

        Livewire::test(PaymentsBoard::class)
            ->callAction(TestAction::make('voidPayment')->arguments(['payment' => $payment->id]), ['reason' => 'Era con tarjeta'])
            ->assertNotified('Cobro anulado.')
            ->assertSee('Anulado: Era con tarjeta')
            ->assertViewHas('total', 0);

        $this->assertFalse($order->refresh()->isPaid());
        $this->assertSame($cashier->id, $payment->refresh()->voided_by);
    }

    public function test_payment_of_a_closed_table_cannot_be_voided(): void
    {
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $payment = Payment::factory()->for(TableSession::factory()->closed(), 'session')->create();

        $this->assertFalse(app(PaymentRecorder::class)->void($payment, 'Error', $cashier));
        $this->assertFalse($payment->refresh()->isVoided());
    }

    public function test_paid_order_cannot_be_cancelled(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->order(TableSession::factory()->create(), 7000);
        $order->update(['payment_id' => Payment::factory()->create()->id, 'number' => 7]);

        Livewire::test(OrdersBoard::class)
            ->call('move', $order->id, 'new', 'cancelled')
            ->assertNotified('El pedido #007 ya está pagado. Primero hay que anular el cobro.');

        $this->assertSame(OrderStatus::New, $order->refresh()->status);
    }

    public function test_payments_page_adds_up_the_chosen_day_by_method(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        Payment::factory()->create(['amount' => 10000, 'tip' => 1000]);
        Payment::factory()->create(['amount' => 4000, 'method' => PaymentMethod::Card]);
        Payment::factory()->voided()->create(['amount' => 9000]);
        Payment::factory()->create(['amount' => 6000, 'business_date' => '2026-01-10']);

        Livewire::test(PaymentsBoard::class)
            ->assertViewHas('total', 1500000)
            ->assertViewHas('tips', 100000)
            ->assertViewHas('totalsByMethod', fn ($totals): bool => $totals->all() === ['Tarjeta' => 400000, 'Efectivo' => 1100000])
            ->set('date', '2026-01-10')
            ->assertViewHas('total', 600000);
    }

    public function test_payments_page_falls_back_to_today_when_the_date_is_invalid(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        Payment::factory()->create(['amount' => 10000]);

        $this->get('/pedidos/cobros?fecha=cualquiera')->assertOk()->assertSee("$\u{00A0}10.000");
    }

    public function test_ticket_shows_what_was_paid_and_the_total(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $payment = Payment::factory()->create(['amount' => 7000, 'tip' => 700]);
        $order = $this->order($payment->session, 7000);
        $order->update(['payment_id' => $payment->id]);
        OrderItem::factory()->for($order)->create(['name' => 'Milanesa', 'quantity' => 2, 'unit_price' => 3500]);

        $this->get(route('filament.pedidos.payments.ticket', $payment))
            ->assertOk()
            ->assertSee('logo-ink.png')
            ->assertSeeInOrder([$payment->session->table->name(), '2 × Milanesa', 'Propina', "$\u{00A0}700", 'Total', "$\u{00A0}7.700", 'Efectivo', 'no válido como factura'])
            ->assertDontSee('ANULADO');
    }

    public function test_ticket_of_a_voided_payment_says_so(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);

        $this->get(route('filament.pedidos.payments.ticket', Payment::factory()->voided()->create()))->assertSee('ANULADO');
    }

    #[TestWith([StaffRole::Waiter])]
    #[TestWith([StaffRole::Kitchen])]
    public function test_only_the_cashier_opens_tickets(StaffRole $role): void
    {
        $this->actingAsStaff($role);

        $this->get(route('filament.pedidos.payments.ticket', Payment::factory()->create()))->assertForbidden();
    }

    public function test_visitors_cannot_open_tickets(): void
    {
        $this->get(route('filament.pedidos.payments.ticket', Payment::factory()->create()))->assertRedirect('/pedidos/login');
    }

    public function test_customer_sees_which_orders_are_paid_and_owes_only_the_rest(): void
    {
        $guest = $this->actingAsNewGuest();
        Order::factory()->for($guest, 'guest')->create(['total' => 7000, 'payment_id' => Payment::factory()]);
        $unpaid = Order::factory()->for($guest, 'guest')->create(['total' => 5000]);

        $this->get($this->tableRoute('cart', $guest))->assertSee('· Pagado')->assertSeeInOrder(['Total a pagar', "$\u{00A0}5.000"]);

        $unpaid->update(['payment_id' => Payment::factory()->create()->id]);
        $this->get($this->tableRoute('cart', $guest))->assertSee('Tu cuenta está paga');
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

    private function order(TableSession $session, int $total): Order
    {
        return Order::factory()->for(TableGuest::factory()->for($session, 'session'), 'guest')->create(['total' => $total]);
    }
}
