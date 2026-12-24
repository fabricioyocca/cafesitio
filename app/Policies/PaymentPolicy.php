<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\Payment;
use App\Models\User;

/**
 * Only the cashier and the manager of the branch handle money.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->worksAs(null, StaffRole::Cashier);
    }

    /**
     * The branch is the one of the account being charged.
     */
    public function create(User $user, ?int $branchId = null): bool
    {
        return $user->worksAs($branchId, StaffRole::Cashier);
    }

    public function void(User $user, Payment $payment): bool
    {
        return $user->worksAs($payment->branch_id, StaffRole::Cashier);
    }
}
