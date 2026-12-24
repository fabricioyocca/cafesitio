<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TakeawayMode;
use App\Exceptions\MercadoPagoException;
use App\Exceptions\OnlinePaymentException;
use App\Models\OnlineCheckout;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\Takeaway;
use App\Support\CurrentBranch;
use App\Support\Money;
use App\Support\PayableAccount;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Payments made from the customer's phone. Nothing the browser says counts as a
 * payment: it is always confirmed with the Mercado Pago API.
 */
class OnlinePayments
{
    private const SECONDS_BETWEEN_CHECKS = 4;

    private const SECONDS_AFTER_FAILURE = 30;

    private const RECENT_CHECK_KEY = 'online-payments-check';

    public function __construct(private MercadoPagoClient $mercadoPago, private PickupSchedule $schedule, private CurrentBranch $currentBranch) {}

    public function isAvailable(): bool
    {
        return $this->mercadoPago->isConfigured();
    }

    /**
     * Prepare the payment of the customer's account, or of the whole table. The total they
     * saw is only compared with the real one: amounts never come from the browser.
     *
     * @throws OnlinePaymentException
     */
    public function start(TableGuest $guest, bool $wholeTable, int $tipCents, int $seenTotalCents): OnlineCheckout
    {
        $table = $guest->session->table;

        return $this->begin(
            $guest->session,
            $guest,
            fn (): Collection => ($wholeTable ? $guest->session->unpaidOrders() : $guest->unpaidOrders())->orderBy('orders.id')->get(),
            $tipCents,
            $seenTotalCents,
            $this->publicUrl('table.payment.show', ['table' => $table->token]),
        );
    }

    /**
     * Prepare the payment of what has to be paid before preparing it.
     *
     * @throws OnlinePaymentException
     */
    public function startTakeaway(Takeaway $takeaway, int $tipCents, int $seenTotalCents): OnlineCheckout
    {
        return $this->begin(
            $takeaway,
            null,
            fn (): Collection => $takeaway->unpaidOrders()->where('status', OrderStatus::AwaitingPayment)->get()->each($this->ensureItIsInTime(...)),
            $tipCents,
            $seenTotalCents,
            $this->publicUrl('takeaway.payment.show', ['takeaway' => $takeaway->token]),
        );
    }

    /**
     * Whether a prepaid takeaway order can still be ready for its time. Whoever is paying
     * gets a few minutes of grace over the time asked for when ordering.
     */
    public function isInTime(Order $order): bool
    {
        $earliestPickup = $this->schedule->earliest(TakeawayMode::Prepaid)->subMinutes(config('ordering.checkout_minutes'));

        return $order->created_at->gte(now()->subMinutes(config('ordering.takeaway.payment_minutes')))
            && ($order->pickup_at ? $order->pickup_at->gte($earliestPickup) : $this->schedule->isOpen());
    }

    /**
     * Ask Mercado Pago whether the attempt was paid. Returns false when it did not answer.
     */
    public function check(OnlineCheckout $checkout): bool
    {
        if (! Cache::add("online-checkout-check:{$checkout->id}", true, self::SECONDS_BETWEEN_CHECKS)) {
            return true;
        }

        try {
            $payments = $this->mercadoPago->paymentsFor($checkout->reference);
        } catch (MercadoPagoException $exception) {
            report($exception);

            return false;
        }

        foreach ($payments as $payment) {
            $this->apply($payment);
        }

        return true;
    }

    /**
     * Confirm every recent attempt of the account.
     */
    public function checkAccount(PayableAccount $account): void
    {
        foreach ($account->onlineCheckouts()->awaitingConfirmation()->get() as $checkout) {
            $this->check($checkout);
        }
    }

    /**
     * Confirm what is being paid right now. The staff screens call it every
     * few seconds, so the ones of every branch share one request and it is skipped when
     * nobody is paying.
     */
    public function checkRecent(): void
    {
        $isSomebodyPaying = $this->isAvailable() && $this->currentBranch->runForAll(fn (): bool => OnlineCheckout::query()
            ->awaitingConfirmation()
            ->whereNotNull('payment_url')
            ->where('expires_at', '>', now()->subMinutes(5))
            ->exists());

        if (! $isSomebodyPaying || ! Cache::add(self::RECENT_CHECK_KEY, true, self::SECONDS_BETWEEN_CHECKS)) {
            return;
        }

        try {
            $payments = $this->mercadoPago->recentPayments();
        } catch (MercadoPagoException $exception) {
            Cache::put(self::RECENT_CHECK_KEY, true, self::SECONDS_AFTER_FAILURE);
            report($exception);

            return;
        }

        foreach ($payments as $payment) {
            $this->apply($payment);
        }
    }

    /**
     * Process a notification, or look at a payment again. Only the identifier is trusted.
     *
     * @throws MercadoPagoException
     */
    public function checkPayment(string $paymentId): void
    {
        $payment = $this->mercadoPago->payment($paymentId);

        if ($payment) {
            $this->apply($payment);
        }
    }

    /**
     * Stop the attempts whose orders were paid some other way, or whose table was closed.
     */
    public function expireObsolete(TableSession $session): void
    {
        $unpaidIds = $session->is_open ? $session->unpaidOrders()->pluck('orders.id')->all() : [];

        $session->onlineCheckouts()->active()->get()
            ->filter(fn (OnlineCheckout $checkout): bool => array_diff($checkout->order_ids, $unpaidIds) !== [])
            ->each($this->expire(...));
    }

    /**
     * @throws OnlinePaymentException
     */
    private function ensureItIsInTime(Order $order): void
    {
        if (! $this->isInTime($order)) {
            throw new OnlinePaymentException('Ya no llegamos a tener listo este pedido para esa hora. Armalo de nuevo y elegí otro horario.');
        }

        $isForToday = $order->pickup_at === null || $order->pickup_at->copy()->timezone(config('ordering.timezone'))->toDateString() === Product::today();
        $soldOut = $isForToday
            ? Product::query()->whereKey($order->items()->pluck('product_id'))->get()->first(fn (Product $product): bool => $product->isSoldOut())
            : null;

        if ($soldOut) {
            throw new OnlinePaymentException("{$soldOut->name} se agotó por hoy. Armá el pedido de nuevo sin ese producto.");
        }
    }

    /**
     * @param  Closure(): Collection<int, Order>  $findOrders
     *
     * @throws OnlinePaymentException
     */
    private function begin(PayableAccount&Model $account, ?TableGuest $guest, Closure $findOrders, int $tipCents, int $seenTotalCents, ?string $returnUrl): OnlineCheckout
    {
        if (! $this->isAvailable()) {
            throw new OnlinePaymentException('El pago con Mercado Pago no está disponible. Consultá al personal.');
        }

        // Something paid moments ago must not be charged again.
        $this->checkAccount($account);

        [$checkout, $replaced] = DB::transaction(fn (): array => $this->prepare($account, $guest, $findOrders, $tipCents, $seenTotalCents));

        if ($replaced) {
            $this->expire($replaced);
        }

        if ($checkout->payment_url) {
            return $checkout;
        }

        try {
            $preference = $this->mercadoPago->createPreference(
                $checkout,
                "MANINA {$checkout->branch->name} · {$account->accountName()}",
                $returnUrl,
                $this->publicUrl('mercadopago.webhook', ['source_news' => 'webhooks']),
            );
        } catch (MercadoPagoException $exception) {
            $checkout->delete();
            report($exception);

            throw new OnlinePaymentException('Mercado Pago no respondió. Probá de nuevo en un momento o consultá al personal.', previous: $exception);
        }

        $checkout->update(['preference_id' => $preference['id'], 'payment_url' => $preference['url']]);

        return $checkout;
    }

    /**
     * @param  Closure(): Collection<int, Order>  $findOrders
     * @return array{OnlineCheckout, ?OnlineCheckout} The attempt to pay, and the previous one it replaces.
     *
     * @throws OnlinePaymentException
     */
    private function prepare(PayableAccount&Model $account, ?TableGuest $guest, Closure $findOrders, int $tipCents, int $seenTotalCents): array
    {
        $account = $account->newQuery()->lockForUpdate()->findOrFail($account->getKey());

        if (! $account->acceptsPayments()) {
            throw new OnlinePaymentException('Esta cuenta ya está cerrada. Consultá al personal.');
        }

        $orders = $findOrders();
        $amountCents = $orders->sum(fn (Order $order): int => Money::toCents($order->total));

        if ($orders->isEmpty() || $amountCents !== $seenTotalCents) {
            throw new OnlinePaymentException('La cuenta cambió. Revisá el total y volvé a intentar.');
        }

        $orderIds = $orders->modelKeys();
        $active = $account->onlineCheckouts()->active()->get();

        if ($active->contains(fn (OnlineCheckout $checkout): bool => $checkout->table_guest_id !== $guest?->id && $checkout->includesAnyOf($orderIds))) {
            throw new OnlinePaymentException('Otra persona de la mesa está pagando esta cuenta en este momento. Probá en unos minutos.');
        }

        $previous = $active->firstWhere('table_guest_id', $guest?->id);

        if ($previous?->payment_url && $previous->order_ids === $orderIds && Money::toCents($previous->tip) === $tipCents) {
            return [$previous, null];
        }

        $previous?->update(['expires_at' => now()]);

        return [$account->onlineCheckouts()->create([
            'reference' => (string) Str::uuid(),
            'table_guest_id' => $guest?->id,
            'order_ids' => $orderIds,
            'amount' => Money::fromCents($amountCents),
            'tip' => Money::fromCents($tipCents),
            'expires_at' => now()->addMinutes(config('ordering.checkout_minutes')),
        ]), $previous];
    }

    /**
     * Record a payment as Mercado Pago reports it, in the branch where it was started. It can
     * run any number of times.
     *
     * @param  array<string, mixed>  $data
     */
    private function apply(array $data): void
    {
        $checkout = $this->currentBranch->runForAll(fn (): ?OnlineCheckout => OnlineCheckout::query()
            ->where('reference', (string) ($data['external_reference'] ?? ''))
            ->first());

        if (! $checkout || blank($data['id'] ?? null)) {
            return;
        }

        $this->currentBranch->runFor($checkout->branch, fn () => match ($data['status'] ?? null) {
            'approved' => $this->record($checkout, $data),
            'refunded', 'charged_back' => $this->markAsReturned((string) $data['id'], $data['status']),
            default => null,
        });
    }

    /**
     * The money is already in the account, so it is always recorded. When it does not match
     * what is owed, for example because somebody paid twice, the cashier is told.
     *
     * @param  array<string, mixed>  $data
     */
    private function record(OnlineCheckout $checkout, array $data): void
    {
        DB::transaction(function () use ($checkout, $data): void {
            $account = $checkout->account()->newQuery()->lockForUpdate()->findOrFail($checkout->account()->getKey());

            if (Payment::query()->where('external_id', (string) $data['id'])->exists()) {
                return;
            }

            $paidCents = Money::toCents($data['transaction_amount'] ?? 0);
            $isExpectedAmount = ($data['currency_id'] ?? null) === 'ARS' && $paidCents === $checkout->totalCents();
            $orders = $isExpectedAmount
                ? $account->unpaidOrders()->whereKey($checkout->order_ids)->lockForUpdate()->get()
                : Order::query()->whereKey([])->get();
            $extraCents = Money::toCents($checkout->amount) - $orders->sum(fn (Order $order): int => Money::toCents($order->total));

            $payment = $account->payments()->create([
                'business_date' => now(config('ordering.timezone'))->toDateString(),
                'method' => PaymentMethod::MercadoPago,
                'amount' => $isExpectedAmount ? $checkout->amount : Money::fromCents($paidCents),
                'tip' => $isExpectedAmount ? $checkout->tip : 0,
                'online_checkout_id' => $checkout->id,
                'external_id' => (string) $data['id'],
                'review_note' => match (true) {
                    ! $isExpectedAmount => 'El importe no coincide con la cuenta. Revisalo en Mercado Pago.',
                    $extraCents > 0 => 'Pagó '.Money::format($extraCents).' que ya estaban cobrados o cancelados. Devolvelos desde Mercado Pago.',
                    default => null,
                },
            ]);

            Order::query()->whereKey($orders->modelKeys())->update(['payment_id' => $payment->id]);
            $orders->where('status', OrderStatus::AwaitingPayment)->each(fn (Order $order): bool => $order->update([
                'status' => OrderStatus::New,
                'kitchen_at' => $this->schedule->kitchenTime($order->pickup_at, $order->takeaway_mode),
            ]));

            if ($payment->review_note) {
                Log::warning('An online payment needs to be reviewed.', ['payment' => $payment->id]);
            }
        });
    }

    private function markAsReturned(string $externalId, string $status): void
    {
        DB::transaction(function () use ($externalId, $status): void {
            $payment = Payment::query()->where('external_id', $externalId)->whereNull('voided_at')->lockForUpdate()->first();

            if (! $payment) {
                return;
            }

            // What had to be paid beforehand is not prepared without its payment.
            $payment->orders()
                ->where('takeaway_mode', TakeawayMode::Prepaid)
                ->whereIn('status', OrderStatus::active())
                ->update(['status' => OrderStatus::Cancelled, 'cancel_reason' => 'Se devolvió el pago']);
            $payment->orders()->update(['payment_id' => null]);
            $payment->update([
                'voided_at' => now(),
                'void_reason' => $status === 'refunded' ? 'Devuelto en Mercado Pago' : 'El cliente desconoció el pago (contracargo)',
            ]);
        });
    }

    /**
     * Best effort: if it fails and the customer pays anyway, the payment is flagged for review.
     */
    private function expire(OnlineCheckout $checkout): void
    {
        $checkout->update(['expires_at' => now()]);

        if (! $checkout->preference_id) {
            return;
        }

        try {
            $this->mercadoPago->expirePreference($checkout->preference_id);
        } catch (MercadoPagoException $exception) {
            report($exception);
        }
    }

    /**
     * Mercado Pago only accepts public HTTPS addresses. Without one, customers go back by
     * themselves and the payment is confirmed by asking the API.
     *
     * @param  array<string, string>  $parameters
     */
    private function publicUrl(string $route, array $parameters): ?string
    {
        $baseUrl = rtrim((string) config('app.url'), '/');

        return str_starts_with($baseUrl, 'https://') ? $baseUrl.route($route, $parameters, absolute: false) : null;
    }
}
