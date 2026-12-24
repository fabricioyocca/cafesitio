<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StaffRole;
use App\Enums\TakeawayMode;
use App\Filament\Orders\Pages\OrdersBoard;
use App\Filament\Orders\Pages\PaymentsBoard;
use App\Filament\Orders\Pages\TakeawaysBoard;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderWorkflow;
use App\Services\PaymentRecorder;
use App\Services\TakeawayAccess;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTakeaways;
use Tests\TestCase;

class TakeawaysBoardTest extends TestCase
{
    use InteractsWithTakeaways, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
        $this->travelToAnOpenMorning();
    }

    public function test_board_lists_requests_and_upcoming_orders_but_not_unpaid_ones(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $requested = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);
        $later = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::New);
        $sooner = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::New, ['pickup_at' => now()->addDay()]);
        $unpaid = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment);

        Livewire::test(TakeawaysBoard::class)
            ->assertSeeInOrder(['Por confirmar', $requested->displayNumber(), 'Próximos retiros', $sooner->displayNumber(), $later->displayNumber()])
            ->assertDontSee($unpaid->displayNumber());
    }

    public function test_kitchen_sees_what_is_coming_without_phones_or_answers(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        Livewire::test(TakeawaysBoard::class)
            ->assertSee($order->displayNumber())
            ->assertDontSee($order->takeaway->phone)
            ->assertActionHidden($this->action('accept', $order))
            ->assertActionHidden($this->action('reject', $order))
            ->assertActionHidden('toggleAccepting');
    }

    public function test_accepted_request_waits_until_the_kitchen_needs_it(): void
    {
        $waiter = $this->actingAsStaff(StaffRole::Waiter);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        Livewire::test(TakeawaysBoard::class)->callAction($this->action('accept', $order))->assertNotified();

        $order->refresh();
        $this->assertSame([OrderStatus::New, $waiter->id], [$order->status, $order->status_changed_by]);
        $this->assertTrue($order->kitchen_at->equalTo($order->pickup_at->subDay()));
        Livewire::test(OrdersBoard::class)->assertDontSee($order->displayNumber());
        $this->travel(2)->days();
        Livewire::test(OrdersBoard::class)->assertSee(['Para llevar', $order->displayNumber()]);
        $this->get($order->takeaway->url())->assertSee('Encargo confirmado');
    }

    public function test_request_cannot_be_accepted_after_its_pickup_time(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested, ['pickup_at' => now()->subHour()]);

        Livewire::test(TakeawaysBoard::class)->callAction($this->action('accept', $order));

        $this->assertSame(OrderStatus::Requested, $order->refresh()->status);
    }

    public function test_customer_sees_why_a_request_was_turned_down(): void
    {
        $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        Livewire::test(TakeawaysBoard::class)
            ->callAction($this->action('reject', $order), ['reason' => ''])
            ->assertHasActionErrors(['reason' => 'required']);
        $this->assertSame(OrderStatus::Requested, $order->refresh()->status);

        Livewire::test(TakeawaysBoard::class)->callAction($this->action('reject', $order), ['reason' => 'No llegamos <b>ese día</b>']);

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->get($order->takeaway->url())->assertSee('No llegamos <b>ese día</b>');
    }

    public function test_request_already_in_preparation_is_not_turned_down(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Preparing);

        Livewire::test(TakeawaysBoard::class)->callAction($this->action('reject', $order), ['reason' => 'Tarde']);

        $this->assertSame(OrderStatus::Preparing, $order->refresh()->status);
    }

    public function test_request_is_charged_before_it_is_handed_over(): void
    {
        CashRegister::factory()->create();
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Ready);

        $board = Livewire::test(TakeawaysBoard::class)->call('deliver', $order->id)->assertNotified("Falta cobrar el pedido {$order->displayNumber()}.");
        $this->assertFalse(app(OrderWorkflow::class)->move($order->refresh(), OrderStatus::Ready, OrderStatus::Delivered, $cashier));

        $board->callAction($this->action('charge', $order), ['method' => PaymentMethod::Cash->value, 'tip' => 500])
            ->assertHasNoActionErrors()
            ->call('deliver', $order->id);

        $payment = Payment::query()->sole();
        $this->assertSame(['5000.00', '500.00', $order->takeaway_id], [$payment->amount, $payment->tip, $payment->takeaway_id]);
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
    }

    public function test_unanswered_request_cannot_be_charged(): void
    {
        CashRegister::factory()->create();
        $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        Livewire::test(TakeawaysBoard::class)->callAction($this->action('charge', $order), ['method' => PaymentMethod::Cash->value, 'tip' => null]);

        $this->assertDatabaseEmpty('payments');
    }

    #[TestWith([StaffRole::Waiter])]
    #[TestWith([StaffRole::Kitchen])]
    public function test_only_the_cashier_charges(StaffRole $role): void
    {
        $this->actingAsStaff($role);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Ready);

        Livewire::test(TakeawaysBoard::class)->assertActionHidden($this->action('charge', $order));
    }

    public function test_payment_and_ticket_name_the_customer(): void
    {
        CashRegister::factory()->create();
        $cashier = $this->actingAsStaff(StaffRole::Cashier);
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Ready);
        $payment = app(PaymentRecorder::class)->record($order->takeaway, [$order->id], PaymentMethod::Cash, 0, $cashier);

        Livewire::test(PaymentsBoard::class)->assertSee(['Para llevar · Ana', $order->displayNumber()]);
        $this->get(route('filament.pedidos.payments.ticket', $payment))->assertOk()->assertSee(['Para llevar · Ana', $order->displayNumber()]);

        Livewire::test(PaymentsBoard::class)->callAction(TestAction::make('voidPayment')->arguments(['payment' => $payment->id]), ['reason' => 'Error']);
        $this->assertFalse($order->refresh()->isPaid());
    }

    public function test_staff_pauses_and_resumes_takeaway(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);

        Livewire::test(TakeawaysBoard::class)->callAction('toggleAccepting');
        $this->assertFalse(app(TakeawayAccess::class)->isAccepting());

        Livewire::test(TakeawaysBoard::class)->callAction('toggleAccepting');
        $this->assertTrue(app(TakeawayAccess::class)->isAccepting());
    }

    public function test_new_request_alerts_whoever_answers_it(): void
    {
        $this->actingAsStaff(StaffRole::Waiter);
        $board = Livewire::test(TakeawaysBoard::class);
        $orders = Livewire::test(OrdersBoard::class);

        $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        $board->call('refreshBoard')->assertDispatched('order-alert')->call('refreshBoard')->assertNotDispatched('order-alert');
        $orders->call('checkForOrders')->assertDispatched('order-alert')->assertSee('Hay 1 encargo por confirmar');
    }

    public function test_new_request_does_not_disturb_the_kitchen(): void
    {
        $this->actingAsStaff(StaffRole::Kitchen);
        $orders = Livewire::test(OrdersBoard::class);

        $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        $orders->call('checkForOrders')->assertNotDispatched('order-alert')->assertDontSee('por confirmar');
    }

    private function actingAsStaff(StaffRole $role): User
    {
        $user = User::factory()->withRole($role)->create();
        $this->actingAs($user);

        return $user;
    }

    private function action(string $name, Order $order): TestAction
    {
        return TestAction::make($name)->arguments(['order' => $order->id]);
    }
}
