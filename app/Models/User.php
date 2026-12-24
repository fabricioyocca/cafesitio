<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\StaffRole;
use App\Support\CurrentBranch;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_admin' => false,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BranchAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(BranchAssignment::class);
    }

    /**
     * Administrators can enter both panels. The rest of the staff only enters /pedidos,
     * where they reach the branches they work in that day.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && match ($panel->getId()) {
            'admin' => $this->is_admin,
            'pedidos' => true,
            default => false,
        };
    }

    /**
     * Branches this person can work in today.
     *
     * @return Collection<int, Branch>
     */
    public function getTenants(Panel $panel): Collection
    {
        $branches = Branch::query()->orderBy('sort_order')->orderBy('name')->get();

        return $branches->filter($this->canAccessTenant(...))->values();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Branch && $this->is_active && ($this->is_admin || $this->roleAt($tenant->id) !== null);
    }

    /**
     * Role in the branch today, or null when they do not work there.
     */
    public function roleAt(?int $branchId): ?StaffRole
    {
        $today = BranchAssignment::today();

        return $this->assignments
            ->where('branch_id', $branchId)
            ->filter(fn (BranchAssignment $assignment): bool => $assignment->isValidOn($today))
            ->sortByDesc(fn (BranchAssignment $assignment): array => $assignment->precedence())
            ->first()
            ?->role;
    }

    /**
     * Whether they can do in that branch what any of the roles does. The manager can do
     * everything there, and administrators everywhere. Without a branch it is the current one.
     */
    public function worksAs(?int $branchId, StaffRole ...$roles): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $role = $this->is_admin ? StaffRole::Manager : $this->roleAt($branchId ?? app(CurrentBranch::class)->id());

        return $role === StaffRole::Manager || in_array($role, $roles, true);
    }

    public function managesBranch(?int $branchId = null): bool
    {
        return $this->worksAs($branchId);
    }

    public function servesTables(?int $branchId = null): bool
    {
        return $this->worksAs($branchId, StaffRole::Waiter, StaffRole::Cashier);
    }
}
