<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\StaffRole;
use App\Filament\Orders\Pages\PaymentsBoard;
use App\Filament\Orders\Pages\TablesBoard;
use App\Models\CashRegister;
use App\Models\OnlineCheckout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableGuest;
use App\Models\User;
use App\Services\PaymentRecorder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTables;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use InteractsWithTables, RefreshDatabase;

    private const PAYMENT_URL = 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=1-abc';

    private const SECRET = 'clave-de-prueba';

    /** @var list<array<string, mixed>> Payments Mercado Pago knows about. */
    private array $remotePayments = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.mercadopago.access_token' => 'token-de-prueba', 'services.mercadopago.webhook_secret' => self::SECRET]);
        Http::preventStrayRequests();
        Http::fake([
            'api.mercadopago.com/checkout/preferences' => Http::response(['id' => '1-abc', 'init_point' => self::PAYMENT_URL], 201),
            'api.mercadopago.com/checkout/preferences/*' => Http::response(['id' => '1-abc']),
            'api.mercadopago.com/v1/payments/search*' => fn (Request $request) => Http::response([
                'results' => array_values(array_filter($this->remotePayments, fn (array $payment): bool => ! isset($request['external_reference']) || $payment['external_reference'] === $request['external_reference'])),
            ]),
            'api.mercadopago.com/v1/payments/*' => function (Request $request) {
                $payment = collect($this->remotePayments)->firstWhere('id', (int) basename($request->url()));

                return $payment ? Http::response($payment) : Http::response(['message' => 'Payment not found'], 404);
            },
        ]);
    }

    public function test_customer_pays_their_account_with_tip(): void
    {
        $guest = $this->actingAsNewGuest();
        $order = $this->order($guest, 7050);
        $this->order(TableGuest::factory()->for($guest->session, 'session')->create(), 5000);

        $this->pay($guest, ['seen_own' => 705000, 'seen_table' => 1205000, 'tip' => '10'])->assertRedirect(self::PAYMENT_URL);

        $checkout = OnlineCheckout::query()->sole();
        $this->assertSame([[$order->id], '7050.00', '705.00'], [$checkout->order_ids, $checkout->amount, $checkout->tip]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer token-de-prueba')
            && $request['external_reference'] === $checkout->reference
            && array_column($request['items'], 'unit_price') === [7050.0, 705.0]);
        $this->assertDatabaseEmpty('payments');
    }

    public function test_customer_can_pay_the_whole_table_without_seeing_what_others_ordered(): void
    {
        $guest = $this->actingAsNewGuest();
        $own = $this->order($guest, 7000);
        $other = $this->order(TableGuest::factory()->for($guest->session, 'session')->create(['name' => 'Bruno']), 5000);

        $this->get($this->tableRoute('cart', $guest))->assertSee(['Toda la mesa', "$\u{00A0}12.000"])->assertDontSee('Bruno');
        $this->pay($guest, ['scope' => 'table', 'seen_own' => 700000, 'seen_table' => 1200000])->assertRedirect(self::PAYMENT_URL);

        $this->assertSame([$own->id, $other->id], OnlineCheckout::query()->sole()->order_ids);
    }

    public function test_payment_does_not_start_when_the_total_changed(): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);

        $this->pay($guest, ['seen_own' => 100, 'seen_table' => 100])->assertSessionHas('payment_error', 'La cuenta cambió. Revisá el total y volvé a intentar.');

        $this->assertDatabaseEmpty('online_checkouts');
        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[TestWith([['tip' => 'other', 'tip_amount' => -50], 'tip_amount'])]
    #[TestWith([['tip' => 'other', 'tip_amount' => '1.500'], 'tip_amount'])]
    #[TestWith([['tip' => '99'], 'tip'])]
    #[TestWith([['scope' => 'otra-mesa'], 'scope'])]
    public function test_invalid_choices_are_rejected(array $data, string $field): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);

        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000, ...$data])->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('online_checkouts');
    }

    public function test_two_people_cannot_pay_the_same_orders_at_once(): void
    {
        $guest = $this->actingAsNewGuest();
        $order = $this->order($guest, 7000);
        OnlineCheckout::factory()->for(TableGuest::factory()->for($guest->session, 'session'), 'guest')->create(['order_ids' => [$order->id]]);

        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000])
            ->assertSessionHas('payment_error', 'Otra persona de la mesa está pagando esta cuenta en este momento. Probá en unos minutos.');

        $this->travel(11)->minutes();
        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000])->assertRedirect(self::PAYMENT_URL);
    }

    public function test_starting_again_with_another_tip_stops_the_previous_attempt(): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);
        $data = ['seen_own' => 700000, 'seen_table' => 700000];

        $this->pay($guest, $data);
        $this->pay($guest, $data)->assertRedirect(self::PAYMENT_URL);
        $this->assertDatabaseCount('online_checkouts', 1);

        $this->pay($guest, [...$data, 'tip' => 'other', 'tip_amount' => 500]);
        $this->assertSame(1, OnlineCheckout::query()->active()->count());
        $this->assertSame('500.00', OnlineCheckout::query()->active()->sole()->tip);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && str_ends_with($request->url(), '/1-abc'));
    }

    public function test_nothing_is_left_behind_when_mercado_pago_fails(): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['message' => 'internal_error'], 500)]);

        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000])
            ->assertSessionHas('payment_error', 'Mercado Pago no respondió. Probá de nuevo en un momento o consultá al personal.');

        $this->assertDatabaseEmpty('online_checkouts');
    }

    public function test_coming_back_saying_it_was_approved_is_not_enough(): void
    {
        $checkout = $this->checkout();

        $this->get($this->returnUrl($checkout).'?status=approved&collection_status=approved&payment_id=1')
            ->assertSessionHas('payment_error');

        $this->assertDatabaseEmpty('payments');
    }

    public function test_confirmed_payment_is_recorded_when_the_customer_comes_back(): void
    {
        $checkout = $this->checkout(tip: 700);
        $this->remotePayment($checkout);

        $this->get($this->returnUrl($checkout))->assertSessionHas('payment_notice', "Recibimos tu pago de $\u{00A0}7.700. ¡Gracias!");

        $payment = Payment::query()->sole();
        $this->assertSame([PaymentMethod::MercadoPago, '7000.00', '700.00', '555', null], [$payment->method, $payment->amount, $payment->tip, $payment->external_id, $payment->review_note]);
        $this->assertSame($payment->id, Order::query()->sole()->payment_id);
    }

    #[TestWith(['rejected'])]
    #[TestWith(['pending'])]
    #[TestWith(['cancelled'])]
    public function test_payments_that_were_not_approved_leave_the_debt(string $status): void
    {
        $checkout = $this->checkout();
        $this->remotePayment($checkout, ['status' => $status]);

        $this->get($this->returnUrl($checkout))->assertSessionHas('payment_error');

        $this->assertDatabaseEmpty('payments');
    }

    public function test_signed_notification_records_the_payment_only_once(): void
    {
        $checkout = $this->checkout();
        $this->remotePayment($checkout);

        $this->notify('555')->assertOk();
        $this->notify('555')->assertOk();

        $this->assertDatabaseCount('payments', 1);
        $this->assertTrue(Order::query()->sole()->isPaid());
    }

    #[TestWith(['otra-clave'])]
    #[TestWith([null])]
    public function test_notification_with_a_wrong_signature_is_rejected(?string $signingSecret): void
    {
        $this->remotePayment($this->checkout());

        $this->notify('555', $signingSecret)->assertUnauthorized();

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('payments');
    }

    public function test_every_notification_is_rejected_when_the_secret_is_missing(): void
    {
        config(['services.mercadopago.webhook_secret' => '']);
        $this->remotePayment($this->checkout());

        $this->notify('555', '')->assertUnauthorized();
    }

    public function test_notification_of_an_unknown_payment_is_accepted_and_ignored(): void
    {
        $this->notify('123456')->assertOk();

        $this->assertDatabaseEmpty('payments');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[TestWith([['transaction_amount' => 1.0]])]
    #[TestWith([['currency_id' => 'BRL']])]
    public function test_payment_with_an_unexpected_amount_is_recorded_for_review_without_paying_the_orders(array $data): void
    {
        $this->remotePayment($this->checkout(), $data);

        $this->notify('555')->assertOk();

        $this->assertSame('El importe no coincide con la cuenta. Revisalo en Mercado Pago.', Payment::query()->sole()->review_note);
        $this->assertFalse(Order::query()->sole()->isPaid());
    }

    public function test_paying_something_already_charged_is_flagged_to_be_refunded(): void
    {
        CashRegister::factory()->create();
        $checkout = $this->checkout();
        $order = Order::query()->sole();
        $cashPayment = app(PaymentRecorder::class)->record($checkout->session, [$order->id], PaymentMethod::Cash, 0, User::factory()->withRole(StaffRole::Cashier)->create());
        $this->remotePayment($checkout);

        $this->notify('555')->assertOk();

        $this->assertSame("Pagó $\u{00A0}7.000 que ya estaban cobrados o cancelados. Devolvelos desde Mercado Pago.", Payment::query()->where('external_id', '555')->sole()->review_note);
        $this->assertSame($cashPayment->id, $order->refresh()->payment_id);
    }

    public function test_payment_that_arrives_after_closing_the_table_is_still_recorded(): void
    {
        $checkout = $this->checkout();
        $checkout->session->update(['is_open' => null, 'closed_at' => now()]);
        $this->remotePayment($checkout);

        $this->notify('555')->assertOk();

        $this->assertTrue(Order::query()->sole()->isPaid());
    }

    public function test_refund_in_mercado_pago_voids_the_payment(): void
    {
        $this->remotePayment($this->checkout());
        $this->notify('555');
        $this->remotePayments[0]['status'] = 'refunded';

        $this->notify('555')->assertOk();

        $this->assertSame('Devuelto en Mercado Pago', Payment::query()->sole()->void_reason);
        $this->assertFalse(Order::query()->sole()->isPaid());
    }

    public function test_online_payment_cannot_be_voided_by_the_cashier(): void
    {
        $this->remotePayment($this->checkout());
        $this->notify('555');

        $this->assertFalse(app(PaymentRecorder::class)->void(Payment::query()->sole(), 'Error', User::factory()->withRole(StaffRole::Cashier)->create()));
        $this->assertTrue(Order::query()->sole()->isPaid());
    }

    public function test_command_confirms_payments_whose_notification_never_arrived(): void
    {
        $this->remotePayment($this->checkout());

        $this->artisan('payments:check-online')->assertSuccessful();

        $this->assertDatabaseCount('payments', 1);
    }

    #[TestWith([TablesBoard::class])]
    #[TestWith([PaymentsBoard::class])]
    public function test_staff_screen_records_and_announces_a_payment_by_itself(string $page): void
    {
        $checkout = $this->checkout();
        $checkout->session->table->update(['number' => 5]);
        $this->actingAsCashier();
        $screen = Livewire::test($page)->call('checkForPayments')->assertNotNotified();

        $this->remotePayment($checkout);
        $this->travel(5)->seconds();
        $screen->call('checkForPayments')
            ->assertNotified("Mesa 5: entró un pago de $\u{00A0}7.000")
            ->assertSee("$\u{00A0}7.000");

        $this->assertTrue(Order::query()->sole()->isPaid());
    }

    public function test_mercado_pago_is_not_asked_when_nobody_is_paying(): void
    {
        OnlineCheckout::factory()->create(['expires_at' => now()->subMinutes(6)]);
        $this->actingAsCashier();

        Livewire::test(TablesBoard::class)->call('checkForPayments');

        Http::assertNothingSent();
    }

    public function test_several_screens_share_the_same_request(): void
    {
        $this->checkout();
        $this->actingAsCashier();

        Livewire::test(TablesBoard::class)->call('checkForPayments');
        Livewire::test(PaymentsBoard::class)->call('checkForPayments');

        Http::assertSentCount(1);
    }

    public function test_screen_keeps_working_when_mercado_pago_fails(): void
    {
        $this->checkout();
        $this->actingAsCashier();
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(status: 500)]);

        $screen = Livewire::test(TablesBoard::class)->call('checkForPayments')->assertOk();
        $this->travel(10)->seconds();
        $screen->call('checkForPayments');

        Http::assertSentCount(1);
    }

    public function test_cashier_is_warned_and_charging_stops_the_attempt_in_progress(): void
    {
        CashRegister::factory()->create();
        $checkout = $this->checkout();
        $this->actingAs(User::factory()->withRole(StaffRole::Cashier)->create());
        Filament::setCurrentPanel('pedidos');

        Livewire::test(TablesBoard::class)
            ->assertSee('Pagando con Mercado Pago')
            ->mountAction(TestAction::make('chargeTable')->arguments(['table' => $checkout->session->dining_table_id]))
            ->assertMountedActionModalSee('Alguien de la mesa está pagando ahora')
            ->assertMountedActionModalSee('Transferencia o QR')
            ->setActionData(['method' => 'cash'])
            ->callMountedAction();

        $this->assertSame(0, OnlineCheckout::query()->active()->count());
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT');
    }

    public function test_cashier_cannot_record_a_mercado_pago_payment_by_hand(): void
    {
        $order = Order::factory()->create();
        $this->actingAs(User::factory()->withRole(StaffRole::Cashier)->create());
        Filament::setCurrentPanel('pedidos');

        Livewire::test(TablesBoard::class)
            ->mountAction(TestAction::make('chargeTable')->arguments(['table' => $order->guest->session->dining_table_id]))
            ->setActionData(['method' => 'mercado_pago'])
            ->callMountedAction()
            ->assertHasFormErrors(['method']);
    }

    public function test_customer_cannot_see_or_confirm_the_payment_of_another_person(): void
    {
        $checkout = $this->checkout();
        $other = $this->actingAsNewGuest($checkout->session, 'Bruno');

        $this->get($this->tableRoute('cart', $other))->assertDontSee('Empezaste un pago');
        $this->get($this->tableRoute('payment.show', $other))->assertSessionMissing(['payment_notice', 'payment_error']);
    }

    public function test_cancelled_order_is_not_charged(): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);
        $this->order($guest, 9000)->update(['status' => OrderStatus::Cancelled]);

        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000])->assertRedirect(self::PAYMENT_URL);

        $this->assertSame('7000.00', OnlineCheckout::query()->sole()->amount);
    }

    public function test_online_payment_is_hidden_and_refused_without_credentials(): void
    {
        config(['services.mercadopago.access_token' => null]);
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);

        $this->get($this->tableRoute('cart', $guest))->assertOk()->assertDontSee('Mercado Pago');
        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000])->assertSessionHas('payment_error');
    }

    public function test_return_and_notification_addresses_are_sent_only_with_a_public_site(): void
    {
        $guest = $this->actingAsNewGuest();
        $this->order($guest, 7000);
        config(['app.url' => 'https://manina.example']);

        $this->pay($guest, ['seen_own' => 700000, 'seen_table' => 700000]);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['back_urls']['success'] === "https://manina.example/mesa/{$guest->session->table->token}/pago"
            && $request['notification_url'] === 'https://manina.example/mercadopago/avisos?source_news=webhooks');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function pay(TableGuest $guest, array $data): TestResponse
    {
        return $this->post($this->tableRoute('payment.store', $guest), ['scope' => 'own', 'tip' => 'none', ...$data]);
    }

    private function order(TableGuest $guest, int $total): Order
    {
        return Order::factory()->for($guest, 'guest')->create(['total' => $total]);
    }

    /**
     * Attempt to pay the only order, of 7.000, made by the customer behind the following requests.
     */
    private function checkout(int $tip = 0): OnlineCheckout
    {
        $guest = $this->actingAsNewGuest();

        return OnlineCheckout::factory()->for($guest, 'guest')->create(['order_ids' => [$this->order($guest, 7000)->id], 'tip' => $tip]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function remotePayment(OnlineCheckout $checkout, array $data = []): void
    {
        $this->remotePayments[] = [
            'id' => 555,
            'status' => 'approved',
            'external_reference' => $checkout->reference,
            'transaction_amount' => $checkout->totalCents() / 100,
            'currency_id' => 'ARS',
            ...$data,
        ];
    }

    private function actingAsCashier(): void
    {
        $this->actingAs(User::factory()->withRole(StaffRole::Cashier)->create());
        Filament::setCurrentPanel('pedidos');
    }

    private function returnUrl(OnlineCheckout $checkout): string
    {
        return route('table.payment.show', ['table' => $checkout->session->table->token]);
    }

    private function notify(string $paymentId, ?string $signingSecret = self::SECRET): TestResponse
    {
        $signature = hash_hmac('sha256', "id:{$paymentId};request-id:solicitud-1;ts:1766466000;", (string) $signingSecret);

        return $this->postJson(
            route('mercadopago.webhook')."?data.id={$paymentId}&type=payment",
            ['type' => 'payment', 'data' => ['id' => $paymentId]],
            $signingSecret === null ? [] : ['x-signature' => "ts=1766466000,v1={$signature}", 'x-request-id' => 'solicitud-1'],
        );
    }
}
