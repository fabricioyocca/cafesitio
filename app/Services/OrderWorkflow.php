<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

/**
 * Moves orders through the kitchen and leaves a record of who did it.
 */
class OrderWorkflow
{
    /**
     * Move the order if it is still in the status the person saw on their screen.
     * Returns false when somebody else changed it first.
     *
     * @throws AuthorizationException
     */
    public function move(Order $order, OrderStatus $from, OrderStatus $to, User $user): bool
    {
        if ($order->status !== $from || ! $from->canBecome($to)) {
            return false;
        }

        Gate::forUser($user)->authorize('moveTo', [$order, $to]);

        return Order::query()
            ->whereKey($order->id)
            ->where('status', $from)
            ->update(['status' => $to, 'status_changed_at' => now(), 'status_changed_by' => $user->id]) === 1;
    }
}
