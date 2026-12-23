<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentCannotBeRecordedException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableSession;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Records the money received by the cashier and which orders it pays.
 */
class PaymentRecorder
{
    /**
     * Pay exactly the given orders. If any of them was paid or cancelled in the
     * meantime nothing is recorded, because the amount charged would be wrong.
     *
     * @param  list<int>  $orderIds
     *
     * @throws AuthorizationException
     * @throws PaymentCannotBeRecordedException
     */
    public function record(TableSession $session, array $orderIds, PaymentMethod $method, int $tipCents, User $receivedBy): Payment
    {
        Gate::forUser($receivedBy)->authorize('create', Payment::class);

        return DB::transaction(function () use ($session, $orderIds, $method, $tipCents, $receivedBy): Payment {
            $session = TableSession::query()->lockForUpdate()->findOrFail($session->id);

            if (! $session->is_open) {
                throw new PaymentCannotBeRecordedException('La mesa ya está cerrada.');
            }

            if ($orderIds === [] || $tipCents < 0) {
                throw new PaymentCannotBeRecordedException('No hay nada para cobrar.');
            }

            $orders = $session->unpaidOrders()->whereKey($orderIds)->lockForUpdate()->get();

            if ($orders->count() !== count(array_unique($orderIds))) {
                throw new PaymentCannotBeRecordedException('La cuenta cambió mientras cobrabas. Volvé a abrir el cobro para ver el total actual.');
            }

            $payment = $session->payments()->create([
                'business_date' => now(config('ordering.timezone'))->toDateString(),
                'method' => $method,
                'amount' => Money::fromCents($orders->sum(fn (Order $order): int => Money::toCents($order->total))),
                'tip' => Money::fromCents($tipCents),
                'received_by' => $receivedBy->id,
            ]);

            Order::query()->whereKey($orders->modelKeys())->update(['payment_id' => $payment->id]);

            return $payment;
        });
    }

    /**
     * Undo a payment recorded by mistake: its orders are unpaid again. Returns false when
     * it was already voided or the table is closed, since the debt could not be charged.
     * Online payments are refunded in Mercado Pago, which then tells us.
     *
     * @throws AuthorizationException
     */
    public function void(Payment $payment, string $reason, User $voidedBy): bool
    {
        Gate::forUser($voidedBy)->authorize('void', $payment);

        return DB::transaction(function () use ($payment, $reason, $voidedBy): bool {
            $session = TableSession::query()->lockForUpdate()->findOrFail($payment->table_session_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $session->is_open || $payment->isVoided() || $payment->isOnline()) {
                return false;
            }

            $payment->orders()->update(['payment_id' => null]);
            $payment->update(['voided_at' => now(), 'voided_by' => $voidedBy->id, 'void_reason' => $reason]);

            return true;
        });
    }
}
