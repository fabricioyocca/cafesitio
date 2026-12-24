<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\User;

/**
 * Only the cashier handles money.
 */
class CashRegisterPolicy
{
    public function manage(User $user): bool
    {
        return $user->is_admin || $user->role === StaffRole::Cashier;
    }
}
