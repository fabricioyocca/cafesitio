<?php

namespace Tests\Feature\Orders;

use App\Enums\PaymentMethod;
use App\Enums\StaffRole;
use App\Exceptions\CashRegisterException;
use App\Filament\Orders\Pages\CashRegisterBoard;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Services\CashDesk;
use App\Services\PaymentRecorder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CashRegisterTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('pedidos');
        $this->cashier = User::factory()->withRole(StaffRole::Cashier)->create();
        $this->actingAs($this->cashier);
    }

    public function test_shift_adds_up_cash_tips_and_movements(): void
    {
        Livewire::test(CashRegisterBoard::class)->callAction('openRegister', ['amount' => 10000])->assertHasNoActionErrors();
        $this->pay(PaymentMethod::Cash, 5000, 500);
        $this->pay(PaymentMethod::Card, 8000);
        Livewire::test(CashRegisterBoard::class)
            ->callAction('moveCash', ['direction' => 'out', 'amount' => 3000, 'reason' => 'Leche'])
            ->assertSee(['Leche', "$\u{00A0}12.500", 'Tarjeta (no va a la caja)', "$\u{00A0}8.000"]);

        Livewire::test(CashRegisterBoard::class)->callAction('closeRegister', ['counted' => 12000, 'note' => 'Vuelto mal dado'])
            ->assertNotified("Caja cerrada. Faltan $\u{00A0}500.")
            ->assertSee(['La caja está cerrada', 'Vuelto mal dado']);

        $register = CashRegister::query()->sole();
        $this->assertSame(['12500.00', '12000.00', $this->cashier->id], [$register->expected_amount, $register->counted_amount, $register->closed_by]);
    }

    public function test_only_one_register_is_open_at_a_time(): void
    {
        CashRegister::factory()->create();

        $this->expectExceptionMessage('La caja ya está abierta.');

        app(CashDesk::class)->open(0, $this->cashier);
    }

    public function test_more_than_there_is_cannot_be_taken_out(): void
    {
        CashRegister::factory()->create(['opening_amount' => 1000]);

        $this->expectExceptionMessage('En la caja no hay tanto efectivo.');

        app(CashDesk::class)->move(-100001, 'Retiro', $this->cashier);
    }

    public function test_voiding_in_the_same_shift_lowers_what_is_expected(): void
    {
        $register = CashRegister::factory()->create(['opening_amount' => 0]);
        $payment = $this->pay(PaymentMethod::Cash, 5000);

        app(PaymentRecorder::class)->void($payment, 'Error', $this->cashier);

        $this->assertSame(0, $register->expectedCents());
        $this->assertDatabaseEmpty('cash_movements');
    }

    public function test_voiding_a_payment_of_a_counted_shift_takes_the_money_from_the_current_one(): void
    {
        CashRegister::factory()->create();
        $payment = $this->pay(PaymentMethod::Cash, 5000);
        $closed = app(CashDesk::class)->close(1500000, null, $this->cashier);
        $current = app(CashDesk::class)->open(2000000, $this->cashier);

        app(PaymentRecorder::class)->void($payment, 'Error', $this->cashier);

        $this->assertSame(1500000, $current->expectedCents());
        $this->assertSame('15000.00', $closed->refresh()->expected_amount);
    }

    public function test_cash_payment_is_not_voided_while_the_register_is_closed(): void
    {
        CashRegister::factory()->create(['opening_amount' => 0]);
        $payment = $this->pay(PaymentMethod::Cash, 5000);
        app(CashDesk::class)->close(500000, null, $this->cashier);

        $this->assertThrows(fn () => app(PaymentRecorder::class)->void($payment, 'Error', $this->cashier), CashRegisterException::class);
        $this->assertFalse($payment->refresh()->isVoided());
        $this->assertSame($payment->id, $payment->orders()->sole()->payment_id);
    }

    #[TestWith([StaffRole::Waiter])]
    #[TestWith([StaffRole::Kitchen])]
    public function test_only_the_cashier_enters(StaffRole $role): void
    {
        $this->actingAs(User::factory()->withRole($role)->create());

        $this->get(CashRegisterBoard::getUrl())->assertForbidden();
    }

    private function pay(PaymentMethod $method, int $total, int $tip = 0): Payment
    {
        $session = TableSession::factory()->create();
        $order = Order::factory()->for(TableGuest::factory()->for($session, 'session'), 'guest')->create(['total' => $total]);

        return app(PaymentRecorder::class)->record($session, [$order->id], $method, $tip * 100, $this->cashier);
    }
}
