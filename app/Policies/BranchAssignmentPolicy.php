<?php

namespace App\Policies;

use App\Enums\StaffRole;
use App\Models\BranchAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who works in a branch is decided by its manager, except for the managers themselves:
 * those are appointed by the administrators, so nobody can extend their own access.
 */
class BranchAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->managesBranch();
    }

    public function create(User $user): bool
    {
        return $user->managesBranch();
    }

    public function update(User $user, BranchAssignment $assignment): bool
    {
        return $user->is_admin
            || ($assignment->role !== StaffRole::Manager && $assignment->user_id !== $user->id && $user->managesBranch($assignment->branch_id));
    }

    /**
     * A new password opens every branch where that person works, so the manager can only
     * change the one of somebody who works nowhere else.
     */
    public function resetPassword(User $user, BranchAssignment $assignment): bool
    {
        return $this->update($user, $assignment)
            && ! $assignment->user->is_admin
            && ($user->is_admin || BranchAssignment::query()
                ->where('user_id', $assignment->user_id)
                ->where(fn (Builder $query): Builder => $query->where('branch_id', '!=', $assignment->branch_id)->orWhere('role', StaffRole::Manager))
                ->doesntExist());
    }

    public function delete(User $user, BranchAssignment $assignment): bool
    {
        return $this->update($user, $assignment);
    }
}
