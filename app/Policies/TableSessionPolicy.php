<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\TableSession;
use App\Models\User;

class TableSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->servesTables();
    }

    public function create(User $user): bool
    {
        return $user->servesTables();
    }

    public function renewCode(User $user, TableSession $session): bool
    {
        return $user->servesTables($session->branch_id);
    }

    public function takeOrder(User $user, TableSession $session): bool
    {
        return $user->servesTables($session->branch_id);
    }

    public function attendCalls(User $user): bool
    {
        return $user->servesTables();
    }

    /**
     * A waiter can only close a table that owes nothing: it was paid, or nobody ordered.
     */
    public function close(User $user, TableSession $session): bool
    {
        return $user->worksAs($session->branch_id, StaffRole::Cashier)
            || ($user->worksAs($session->branch_id, StaffRole::Waiter) && $session->unpaidOrders()->doesntExist());
    }
}
