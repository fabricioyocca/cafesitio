<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\TableSession;
use App\Models\User;

class TableSessionPolicy
{
    /**
     * Administrators can do everything.
     */
    public function before(User $user): ?bool
    {
        return $user->is_admin ? true : null;
    }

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
        return $user->servesTables();
    }

    public function takeOrder(User $user, TableSession $session): bool
    {
        return $user->servesTables();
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
        return $user->role === StaffRole::Cashier
            || ($user->role === StaffRole::Waiter && $session->unpaidOrders()->doesntExist());
    }
}
