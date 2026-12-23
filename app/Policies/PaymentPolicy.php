<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\Payment;
use App\Models\User;

/**
 * Only the cashier handles money.
 */
class PaymentPolicy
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
        return $user->role === StaffRole::Cashier;
    }

    public function create(User $user): bool
    {
        return $user->role === StaffRole::Cashier;
    }

    public function void(User $user, Payment $payment): bool
    {
        return $user->role === StaffRole::Cashier;
    }
}
