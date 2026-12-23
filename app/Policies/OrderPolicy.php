<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Administrators can do everything.
     */
    public function before(User $user): ?bool
    {
        return $user->is_admin ? true : null;
    }

    /**
     * Accept or turn down what a customer asked for on request.
     */
    public function answerRequest(User $user, Order $order): bool
    {
        return $user->servesTables();
    }

    /**
     * The kitchen prepares, and whoever serves the tables delivers. A waiter can only
     * cancel what the kitchen has not started; after that it is up to the cashier.
     */
    public function moveTo(User $user, Order $order, OrderStatus $status): bool
    {
        return match ($status) {
            OrderStatus::New, OrderStatus::Preparing, OrderStatus::Ready => $user->role === StaffRole::Kitchen,
            OrderStatus::Delivered => $user->servesTables(),
            OrderStatus::AwaitingPayment, OrderStatus::Requested => false,
            OrderStatus::Cancelled => $user->role === StaffRole::Cashier
                || ($user->role === StaffRole::Waiter && $order->status === OrderStatus::New),
        };
    }
}
