<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\TakeawayMode;
use App\Models\OnlineCheckout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Takeaway;
use App\Services\OnlinePayments;
use App\Services\TakeawayAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Feature\Concerns\InteractsWithTakeaways;
use Tests\TestCase;

class TakeawayTest extends TestCase
{
    use InteractsWithTakeaways, RefreshDatabase;

    private const PAYMENT_URL = 'https://www.mercadopago.com.ar/checkout/v1/redirect?pref_id=1-abc';

    /** @var list<array<string, mixed>> Payments Mercado Pago knows about. */
    private array $remotePayments = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelToAnOpenMorning();
        URL::defaults(['branch' => $this->branch()->slug]);
        config(['services.mercadopago.access_token' => 'token-de-prueba']);
        Http::preventStrayRequests();
        Http::fake([
            'api.mercadopago.com/checkout/preferences*' => Http::response(['id' => '1-abc', 'init_point' => self::PAYMENT_URL], 201),
            'api.mercadopago.com/v1/payments/search*' => fn () => Http::response(['results' => $this->remotePayments]),
            'api.mercadopago.com/v1/payments/*' => fn () => Http::response($this->remotePayments[0] ?? [], $this->remotePayments ? 200 : 404),
        ]);
    }

    public function test_menu_only_offers_what_is_sold_to_take_away(): void
    {
        $coffee = Product::factory()->create();
        $cake = Product::factory()->create(['takeaway_mode' => TakeawayMode::OnRequest]);
        $dish = Product::factory()->create(['takeaway_mode' => TakeawayMode::Unavailable]);

        $this->get(route('takeaway.menu'))
            ->assertOk()
            ->assertSee([route('takeaway.product', ['product' => $coffee]), route('takeaway.product', ['product' => $cake]), 'Por encargo'])
            ->assertDontSee(route('takeaway.product', ['product' => $dish]));
        $this->get(route('takeaway.product', ['product' => $dish]))->assertNotFound();
        $this->post(route('takeaway.cart.store', ['product' => $dish]), ['quantity' => 1])->assertNotFound();
        $this->assertDatabaseEmpty('takeaways');
    }

    public function test_customer_adds_a_product_and_gets_a_private_cart(): void
    {
        $product = Product::factory()->create();

        $this->post(route('takeaway.cart.store', ['product' => $product]), ['quantity' => 2, 'note' => 'Sin azúcar'])->assertCookie(TakeawayAccess::COOKIE);

        $draft = Takeaway::query()->sole();
        $this->assertSame([$product->id, 2, 'Sin azúcar'], [$draft->cart[0]['product_id'], $draft->cart[0]['quantity'], $draft->cart[0]['note']]);
        $this->get(route('takeaway.show', $draft->token))->assertNotFound();
    }

    public function test_cart_of_another_customer_is_not_visible(): void
    {
        $this->draftWith(Product::factory()->create(['name' => 'Torta secreta']));

        $this->withCookie(TakeawayAccess::COOKIE, Str::random(40))->get(route('takeaway.cart'))->assertOk()->assertDontSee('Torta secreta');
    }

    public function test_customer_changes_and_removes_lines(): void
    {
        $draft = $this->draftWith(Product::factory()->create());
        $line = $draft->cart[0]['key'];

        $this->patch(route('takeaway.cart.update', ['line' => $line]), ['quantity' => 3])->assertRedirect(route('takeaway.cart'));
        $this->assertSame(3, $draft->refresh()->cart[0]['quantity']);

        $this->delete(route('takeaway.cart.destroy', ['line' => $line]));
        $this->assertSame([], $draft->refresh()->cart);
    }

    public function test_mixed_purchase_is_split_into_what_is_paid_now_and_what_is_requested(): void
    {
        $draft = $this->draftWith($this->coffee(), $this->cake());

        $this->place(['request_date' => '2026-03-07', 'request_time' => '17:00', 'seen_total' => 2300000])->assertRedirect($draft->url());

        [$coffee, $cake] = Order::query()->with('items')->orderBy('id')->get()->all();
        $this->assertSame([OrderStatus::AwaitingPayment, '3000.00', null], [$coffee->status, $coffee->total, $coffee->pickup_at]);
        $this->assertSame([OrderStatus::Requested, '20000.00'], [$cake->status, $cake->total]);
        $this->assertTrue($cake->pickup_at->equalTo($this->at('2026-03-07 17:00')));
        $this->assertSame(['Flat white', 'Torta'], [$coffee->items->sole()->name, $cake->items->sole()->name]);
        $this->assertSame(['Ana', '3854123456', []], [$draft->refresh()->name, $draft->phone, $draft->cart]);
        $this->get($draft->url())->assertSee(['Hola, Ana', 'Falta el pago', 'Recibimos tu encargo', 'Pagar con Mercado Pago']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    #[DataProvider('impossibleTimes')]
    public function test_impossible_pickup_times_are_explained(array $data, string $message): void
    {
        $this->draftWith(isset($data['request_date']) ? $this->cake() : $this->coffee());

        $this->place(['seen_total' => isset($data['request_date']) ? 2000000 : 300000, ...$data])->assertSessionHas('order_error', $message);

        $this->assertDatabaseEmpty('orders');
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function impossibleTimes(): array
    {
        $coffee = fn (string $date, string $time): array => ['when' => 'scheduled', 'prepaid_date' => $date, 'prepaid_time' => $time];

        return [
            'too soon' => [$coffee('2026-03-04', '10:10'), 'Necesitamos al menos 20 minutos para prepararlo.'],
            'in the past' => [$coffee('2026-03-03', '17:00'), 'Necesitamos al menos 20 minutos para prepararlo.'],
            'after closing on Sunday' => [$coffee('2026-03-08', '15:00'), 'Los domingos se puede retirar de 09:20 a 14:00.'],
            'too far away' => [$coffee('2026-03-20', '17:00'), 'Elegí un día hasta el 11/03.'],
            'request without notice' => [['request_date' => '2026-03-05', 'request_time' => '09:00'], 'Los encargos se piden con al menos 24 horas de anticipación.'],
        ];
    }

    #[TestWith(['03-07'])]
    #[TestWith(['2026-03-07'])]
    public function test_closed_dates_cannot_be_chosen(string $closedDate): void
    {
        config(['ordering.takeaway.closed_dates' => [$closedDate]]);
        $this->draftWith($this->cake());

        $this->place(['seen_total' => 2000000, 'request_date' => '2026-03-07', 'request_time' => '17:00'])
            ->assertSessionHas('order_error', 'El 07/03 no abrimos. Elegí otro día.');
    }

    public function test_request_needs_a_pickup_time(): void
    {
        $this->draftWith($this->cake());

        $this->place(['seen_total' => 2000000])->assertSessionHas('order_error', 'Elegí día y hora para retirar el encargo.');
    }

    public function test_as_soon_as_possible_is_not_offered_with_the_kitchen_closed(): void
    {
        $this->travelTo($this->at('2026-03-04 22:00'));
        $this->draftWith($this->coffee());

        $this->place()->assertSessionHas('order_error', 'Ahora la cocina está cerrada. Elegí día y hora para retirar.');

        $this->place(['when' => 'scheduled', 'prepaid_date' => '2026-03-05', 'prepaid_time' => '09:00']);
        $this->assertTrue(Order::query()->sole()->pickup_at->equalTo($this->at('2026-03-05 09:00')));
    }

    #[TestWith([['name' => ''], 'name'])]
    #[TestWith([['phone' => '12-34'], 'phone'])]
    #[TestWith([['when' => 'scheduled'], 'prepaid_date'])]
    #[TestWith([['when' => 'scheduled', 'prepaid_date' => '2026-02-31', 'prepaid_time' => '10:00'], 'prepaid_date'])]
    #[TestWith([['request_date' => '2026-03-07'], 'request_time'])]
    public function test_invalid_details_are_rejected(array $data, string $field): void
    {
        $this->draftWith($this->coffee());

        $this->place($data)->assertRedirect(route('takeaway.cart'))->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('orders');
    }

    public function test_purchase_is_not_placed_when_the_price_changed(): void
    {
        $coffee = $this->coffee();
        $this->draftWith($coffee);
        $coffee->update(['price' => 3500]);

        $this->place()->assertSessionHas('order_error', 'La carta cambió mientras armabas el pedido. Revisalo y volvé a enviarlo.');
    }

    public function test_purchase_is_not_placed_while_takeaway_is_paused(): void
    {
        $this->draftWith($this->coffee());
        $this->branch()->update(['accepts_takeaway' => false]);

        $this->place()->assertSessionHas('order_error', 'En este momento no estamos tomando pedidos para llevar. Probá más tarde.');
        $this->get(route('home'))->assertDontSee(route('takeaway.start'));
    }

    public function test_without_online_payments_only_requests_are_taken(): void
    {
        config(['services.mercadopago.access_token' => null]);
        $this->draftWith($this->coffee());
        $this->place()->assertSessionHas('order_error');

        $this->draftWith($this->cake());
        $this->place(['seen_total' => 2000000, 'request_date' => '2026-03-07', 'request_time' => '17:00']);

        $this->assertSame(OrderStatus::Requested, Order::query()->sole()->status);
    }

    public function test_one_phone_cannot_pile_up_unanswered_requests(): void
    {
        foreach (range(1, 3) as $ignored) {
            $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested, takeaway: Takeaway::factory()->create(['phone' => '3854123456']));
        }
        $this->draftWith($this->cake());

        $this->place(['seen_total' => 2000000, 'request_date' => '2026-03-07', 'request_time' => '17:00'])->assertSessionHas('order_error');

        $this->assertDatabaseCount('orders', 3);
    }

    public function test_approved_payment_sends_only_the_prepaid_order_to_the_kitchen(): void
    {
        $order = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment);
        $cake = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested, takeaway: $order->takeaway);

        $this->pay($order->takeaway)->assertRedirect(self::PAYMENT_URL);
        $this->assertSame([$order->id], OnlineCheckout::query()->sole()->order_ids);
        Http::assertSent(fn (Request $request): bool => $request->method() !== 'POST' || $request['payment_methods']['installments'] === 1);
        $this->assertSame(OrderStatus::AwaitingPayment, $order->refresh()->status);

        $this->approve(OnlineCheckout::query()->sole());
        $this->get(route('takeaway.payment.show', $order->takeaway->token))->assertSessionHas('payment_notice');

        $this->assertSame(OrderStatus::New, $order->refresh()->status);
        $this->assertTrue($order->isPaid());
        $this->assertTrue($order->kitchen_at->equalTo(now()));
        $this->assertSame([OrderStatus::Requested, false], [$cake->refresh()->status, $cake->isPaid()]);
        $this->assertSame($order->takeaway_id, Payment::query()->sole()->takeaway_id);
    }

    public function test_scheduled_order_reaches_the_kitchen_shortly_before_its_time(): void
    {
        $order = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment, ['pickup_at' => $this->at('2026-03-04 17:00')]);
        $this->pay($order->takeaway);

        $this->approve(OnlineCheckout::query()->sole());
        app(OnlinePayments::class)->checkRecent();

        $this->assertTrue($order->refresh()->kitchen_at->equalTo($this->at('2026-03-04 16:30')));
        $this->assertFalse(Order::query()->onBoard()->exists());
        $this->travelTo($this->at('2026-03-04 16:30'));
        $this->assertTrue(Order::query()->onBoard()->exists());
    }

    public function test_payment_does_not_start_when_the_order_cannot_be_ready(): void
    {
        $order = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment, ['pickup_at' => $this->at('2026-03-04 10:30')]);
        $this->travelTo($this->at('2026-03-04 10:25'));

        $this->pay($order->takeaway)->assertSessionHas('payment_error', 'Ya no llegamos a tener listo este pedido para esa hora. Armalo de nuevo y elegí otro horario.');

        $this->get($order->takeaway->url())->assertDontSee('Pagar con Mercado Pago');
        $this->assertDatabaseEmpty('online_checkouts');
    }

    public function test_refunded_order_is_not_prepared(): void
    {
        $order = $this->takeawayOrder(TakeawayMode::Prepaid, OrderStatus::AwaitingPayment);
        $this->pay($order->takeaway);
        $this->approve(OnlineCheckout::query()->sole());
        app(OnlinePayments::class)->checkPayment('900');
        $this->assertTrue($order->refresh()->isPaid());

        $this->remotePayments[0]['status'] = 'refunded';
        app(OnlinePayments::class)->checkPayment('900');

        $this->assertSame([OrderStatus::Cancelled, 'Se devolvió el pago'], [$order->refresh()->status, $order->cancel_reason]);
        $this->assertTrue(Payment::query()->sole()->isVoided());
    }

    public function test_purchase_page_is_kept_out_of_search_engines_and_caches(): void
    {
        $order = $this->takeawayOrder(TakeawayMode::OnRequest, OrderStatus::Requested);

        $this->get($order->takeaway->url())
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertDontSee($order->takeaway->phone);
        $this->get(route('takeaway.show', Str::random(40)))->assertNotFound();
        $this->get(route('takeaway.show', (string) $order->takeaway->id))->assertNotFound();
    }

    public function test_abandoned_carts_are_deleted_and_purchases_are_kept(): void
    {
        $this->travel(-3)->days();
        Takeaway::factory()->draft()->create();
        $placed = Takeaway::factory()->create();
        $this->travelToAnOpenMorning();
        $recent = Takeaway::factory()->draft()->create();

        $this->artisan('model:prune', ['--model' => [Takeaway::class]]);

        $this->assertSame([$placed->id, $recent->id], Takeaway::query()->orderBy('id')->pluck('id')->all());
    }

    #[TestWith(['385 412-3456', 'https://wa.me/5493854123456?text=Hola'])]
    #[TestWith(['0385 412 3456', 'https://wa.me/5493854123456?text=Hola'])]
    #[TestWith(['+54 9 385 412 3456', 'https://wa.me/5493854123456?text=Hola'])]
    public function test_whatsapp_link_uses_the_international_number(string $phone, string $url): void
    {
        $this->assertSame($url, (new Takeaway(['phone' => $phone]))->whatsappUrl('Hola'));
    }

    private function coffee(): Product
    {
        return Product::factory()->create(['name' => 'Flat white', 'price' => 3000]);
    }

    private function cake(): Product
    {
        return Product::factory()->create(['name' => 'Torta', 'price' => 20000, 'takeaway_mode' => TakeawayMode::OnRequest]);
    }

    private function draftWith(Product ...$products): Takeaway
    {
        $draft = Takeaway::factory()->draft()->create(['cart' => array_map(fn (Product $product): array => [
            'key' => Str::random(12), 'product_id' => $product->id, 'quantity' => 1, 'option_ids' => [], 'note' => null,
        ], $products)]);
        $this->withCookie(TakeawayAccess::COOKIE, $draft->token);

        return $draft;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function place(array $data = []): TestResponse
    {
        return $this->post(route('takeaway.store'), ['name' => 'Ana', 'phone' => '385 412-3456', 'when' => 'asap', 'seen_total' => 300000, ...$data]);
    }

    private function pay(Takeaway $takeaway): TestResponse
    {
        return $this->post(route('takeaway.payment.store', $takeaway->token), ['scope' => 'own', 'seen_own' => 500000, 'seen_table' => 500000, 'tip' => 'none']);
    }

    private function approve(OnlineCheckout $checkout): void
    {
        $this->remotePayments = [[
            'id' => 900,
            'status' => 'approved',
            'external_reference' => $checkout->reference,
            'transaction_amount' => $checkout->totalCents() / 100,
            'currency_id' => 'ARS',
        ]];
    }
}
