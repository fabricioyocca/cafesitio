<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * The restaurant's answer to what customers ask for on request.
 */
class TakeawayRequests
{
    public function __construct(private PickupSchedule $schedule) {}

    /**
     * Returns false when somebody else answered first or the pick up time has passed.
     *
     * @throws AuthorizationException
     */
    public function accept(Order $order, User $user): bool
    {
        Gate::forUser($user)->authorize('answerRequest', $order);

        if ($order->pickup_at->isPast()) {
            return false;
        }

        return $this->change($order, [OrderStatus::Requested], $user, [
            'status' => OrderStatus::New,
            'kitchen_at' => $this->schedule->kitchenTime($order->pickup_at, $order->takeaway_mode),
        ]);
    }

    /**
     * Turn it down, or cancel it later while nobody started preparing it or paid it.
     *
     * @throws AuthorizationException
     */
    public function reject(Order $order, string $reason, User $user): bool
    {
        Gate::forUser($user)->authorize('answerRequest', $order);

        return $this->change($order, [OrderStatus::Requested, OrderStatus::New], $user, [
            'status' => OrderStatus::Cancelled,
            'cancel_reason' => $reason,
        ]);
    }

    /**
     * @param  list<OrderStatus>  $from
     * @param  array<string, mixed>  $values
     */
    private function change(Order $order, array $from, User $user, array $values): bool
    {
        return Order::query()
            ->whereKey($order->id)
            ->whereIn('status', $from)
            ->whereNull('payment_id')
            ->update([...$values, 'status_changed_at' => now(), 'status_changed_by' => $user->id]) === 1;
    }
}
