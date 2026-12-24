<?php

namespace App\Services;

use App\Enums\StaffRole;
use App\Models\Branch;
use App\Models\BranchAssignment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Adds people to a branch on behalf of its manager.
 */
class StaffManager
{
    /**
     * Create the user of somebody new and give them a place in the branch.
     *
     * @param  array{name: string, email: string, password: string}  $person
     * @param  array{role: StaffRole|string, weekdays?: ?list<int>, starts_on?: ?string, ends_on?: ?string}  $assignment
     *
     * @throws AuthorizationException
     */
    public function hire(Branch $branch, array $person, array $assignment, User $by): BranchAssignment
    {
        return DB::transaction(fn (): BranchAssignment => $this->assign($branch, User::query()->create($person), $assignment, $by));
    }

    /**
     * Give a place in the branch to somebody who already has a user.
     *
     * @param  array{role: StaffRole|string, weekdays?: ?list<int>, starts_on?: ?string, ends_on?: ?string}  $assignment
     *
     * @throws AuthorizationException
     */
    public function assign(Branch $branch, User $user, array $assignment, User $by): BranchAssignment
    {
        $new = new BranchAssignment([
            ...Arr::only($assignment, ['role', 'weekdays', 'starts_on', 'ends_on']),
            'branch_id' => $branch->id,
            'user_id' => $user->id,
        ]);

        // The same rule as for changing it later: nobody extends their own access or appoints a manager.
        Gate::forUser($by)->authorize('update', $new);
        $new->save();

        return $new;
    }

    /**
     * Somebody of the staff by their email. Administrators do not need a place in a branch.
     */
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', mb_strtolower(trim($email)))->where('is_admin', false)->where('is_active', true)->first();
    }
}
