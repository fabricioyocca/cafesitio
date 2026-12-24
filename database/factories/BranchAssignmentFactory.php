<?php

namespace Database\Factories;

use App\Enums\StaffRole;
use App\Models\BranchAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BranchAssignment>
 */
class BranchAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => BranchFactory::sharedId(...),
            'user_id' => User::factory(),
            'role' => StaffRole::Waiter,
        ];
    }
}
