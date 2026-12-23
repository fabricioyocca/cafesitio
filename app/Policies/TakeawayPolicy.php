<?php

namespace App\Policies;

use App\Models\User;

class TakeawayPolicy
{
    /**
     * The kitchen also needs to know what is coming.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_admin || $user->role !== null;
    }

    /**
     * See the customer's phone, and pause or resume the orders.
     */
    public function manage(User $user): bool
    {
        return $user->servesTables();
    }
}
