<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\StaffRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /**
     * Accept or turn down what a customer asked for on request.
     */
    public function answerRequest(User $user, Order $order): bool
    {
        return $user->servesTables($order->branch_id);
    }

    /**
     * The kitchen prepares, and whoever serves the tables delivers. A waiter can only
     * cancel what the kitchen has not started; after that it is up to the cashier. The
     * manager can do all of it.
     */
    public function moveTo(User $user, Order $order, OrderStatus $status): bool
    {
        return match ($status) {
            OrderStatus::New, OrderStatus::Preparing, OrderStatus::Ready => $user->worksAs($order->branch_id, StaffRole::Kitchen),
            OrderStatus::Delivered => $user->servesTables($order->branch_id),
            OrderStatus::AwaitingPayment, OrderStatus::Requested => false,
            OrderStatus::Cancelled => $user->worksAs($order->branch_id, StaffRole::Cashier)
                || ($order->status === OrderStatus::New && $user->worksAs($order->branch_id, StaffRole::Waiter)),
        };
    }
}
