<?php

namespace App\Policies;

use App\Models\DiningTable;
use App\Models\User;

/**
 * Tables and their QR codes are up to the manager of the branch.
 */
class DiningTablePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesBranch();
    }

    public function view(User $user, DiningTable $table): bool
    {
        return $user->managesBranch($table->branch_id);
    }

    public function create(User $user): bool
    {
        return $user->managesBranch();
    }

    public function update(User $user, DiningTable $table): bool
    {
        return $user->managesBranch($table->branch_id);
    }

    public function delete(User $user, DiningTable $table): bool
    {
        return $user->managesBranch($table->branch_id) && $table->sessions()->doesntExist();
    }
}
