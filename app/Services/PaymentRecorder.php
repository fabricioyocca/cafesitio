<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\CashRegisterException;
use App\Exceptions\PaymentCannotBeRecordedException;
use App\Models\CashRegister;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use App\Support\PayableAccount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Records the money received by the cashier and which orders it pays.
 */
class PaymentRecorder
{
    public function __construct(private CashDesk $cashDesk) {}

    /**
     * Pay exactly the given orders. If any of them was paid or cancelled in the
     * meantime nothing is recorded, because the amount charged would be wrong.
     *
     * @param  list<int>  $orderIds
     * @param  PaymentMethod|array<string, int>  $payWith  One method, or the cents paid with each one, tip included.
     * @param  int|null  $cashReceivedCents  Bills handed over, to remember the change. Null when it was exact.
     * @return Payment The first record, which has the orders.
     *
     * @throws AuthorizationException
     * @throws PaymentCannotBeRecordedException
     */
    public function record(PayableAccount&Model $account, array $orderIds, PaymentMethod|array $payWith, int $tipCents, User $receivedBy, ?int $cashReceivedCents = null): Payment
    {
        Gate::forUser($receivedBy)->authorize('create', [Payment::class, $account->branch_id]);

        return DB::transaction(function () use ($account, $orderIds, $payWith, $tipCents, $receivedBy, $cashReceivedCents): Payment {
            $account = $account->newQuery()->lockForUpdate()->findOrFail($account->getKey());

            if (! $account->acceptsPayments()) {
                throw new PaymentCannotBeRecordedException('La cuenta ya está cerrada.');
            }

            if ($orderIds === [] || $tipCents < 0) {
                throw new PaymentCannotBeRecordedException('No hay nada para cobrar.');
            }

            $orders = $account->unpaidOrders()->whereKey($orderIds)->lockForUpdate()->get();

            if ($orders->count() !== count(array_unique($orderIds))) {
                throw new PaymentCannotBeRecordedException('La cuenta cambió mientras cobrabas. Volvé a abrir el cobro para ver el total actual.');
            }

            $consumptionCents = $orders->sum(fn (Order $order): int => Money::toCents($order->total));
            $parts = is_array($payWith)
                ? array_filter($payWith, fn (int $cents): bool => $cents !== 0)
                : [$payWith->value => $consumptionCents + $tipCents];

            if (array_sum($parts) !== $consumptionCents + $tipCents || min($parts) < 0) {
                throw new PaymentCannotBeRecordedException('Lo repartido entre los medios de pago no coincide con el total.');
            }

            $registerId = CashRegister::query()->where('branch_id', $account->branch_id)->open()->lockForUpdate()->value('id');
            $cashCents = $parts[PaymentMethod::Cash->value] ?? null;

            if ($cashCents !== null && $registerId === null) {
                throw new PaymentCannotBeRecordedException('La caja está cerrada. Abrila en la sección Caja para cobrar en efectivo.');
            }

            if ($cashCents !== null && $cashReceivedCents !== null && $cashReceivedCents < $cashCents) {
                throw new PaymentCannotBeRecordedException('Lo que entrega en efectivo no alcanza.');
            }

            $main = null;

            foreach ($parts as $method => $cents) {
                // The consumption is covered first, so the tip is what is left at the end.
                $amountCents = min($cents, $consumptionCents);
                $consumptionCents -= $amountCents;

                $payment = $account->payments()->create([
                    'business_date' => now(config('ordering.timezone'))->toDateString(),
                    'method' => $method,
                    'amount' => Money::fromCents($amountCents),
                    'tip' => Money::fromCents($cents - $amountCents),
                    'received_by' => $receivedBy->id,
                    'cash_register_id' => $registerId,
                    'split_of' => $main?->id,
                    'cash_received' => $method === PaymentMethod::Cash->value && $cashReceivedCents !== null ? Money::fromCents($cashReceivedCents) : null,
                ]);
                $main ??= $payment;
            }

            Order::query()->whereKey($orders->modelKeys())->update(['payment_id' => $main->id]);

            return $main;
        });
    }

    /**
     * Undo a payment recorded by mistake, with all its parts: its orders are unpaid again.
     * Returns false when it was already voided or the account is closed, since the debt could
     * not be charged. Online payments are refunded in Mercado Pago, which then tells us.
     *
     * @throws AuthorizationException
     * @throws CashRegisterException
     */
    public function void(Payment $payment, string $reason, User $voidedBy): bool
    {
        Gate::forUser($voidedBy)->authorize('void', $payment);

        return DB::transaction(function () use ($payment, $reason, $voidedBy): bool {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->split_of ?? $payment->id);
            $account = $payment->account()->newQuery()->lockForUpdate()->findOrFail($payment->account()->getKey());

            if (! $account->acceptsPayments() || $payment->isVoided() || $payment->isOnline()) {
                return false;
            }

            $payment->orders()->update(['payment_id' => null]);

            foreach ($payment->parts() as $part) {
                $part->update(['voided_at' => now(), 'voided_by' => $voidedBy->id, 'void_reason' => $reason]);
                $this->cashDesk->returnVoided($part, $voidedBy);
            }

            return true;
        });
    }
}
