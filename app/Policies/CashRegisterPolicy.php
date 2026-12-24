<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\User;

/**
 * Only the cashier and the manager of the branch handle money.
 */
class CashRegisterPolicy
{
    public function manage(User $user): bool
    {
        return $user->worksAs(null, StaffRole::Cashier);
    }
}
