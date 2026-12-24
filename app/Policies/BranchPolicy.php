<?php

namespace App\Policies;

use App\Models\Branch;
use App\Models\User;

/**
 * Administrators create the branches. Each manager keeps the hours and contact of theirs.
 */
class BranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Branch $branch): bool
    {
        return $user->managesBranch($branch->id);
    }

    public function delete(User $user, Branch $branch): bool
    {
        return $user->is_admin && $branch->isUnused();
    }
}
