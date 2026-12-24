<?php

namespace Tests\Feature\Branches;

use App\Enums\StaffRole;
use App\Filament\Orders\Resources\BranchStaff\Pages\ManageBranchStaff;
use App\Models\Branch;
use App\Models\User;
use App\Services\StaffManager;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class BranchStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private Branch $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->withRole(StaffRole::Manager)->create();
        $this->other = Branch::factory()->create();
        $this->actingAs($this->manager);
        $this->enterOrdersPanel();
    }

    public function test_manager_adds_a_new_employee_to_their_branch(): void
    {
        Livewire::test(ManageBranchStaff::class)
            ->callAction('hire', [
                'name' => 'Carla',
                'email' => 'Carla@Manina.com',
                'password' => 'cocina-segura-1',
                'role' => StaffRole::Kitchen->value,
                'weekdays' => ['5', '6'],
            ])
            ->assertHasNoActionErrors();

        $carla = User::query()->where('email', 'carla@manina.com')->sole();
        $assignment = $carla->assignments()->sole();
        $this->assertTrue(Hash::check('cocina-segura-1', $carla->password));
        $this->assertFalse($carla->is_admin);
        $this->assertSame([$this->branch()->id, StaffRole::Kitchen, [5, 6]], [$assignment->branch_id, $assignment->role, $assignment->weekdays]);
    }

    public function test_employee_needs_a_role_a_strong_password_and_an_unused_email(): void
    {
        Livewire::test(ManageBranchStaff::class)
            ->callAction('hire', ['name' => 'Carla', 'email' => $this->manager->email, 'password' => 'corta', 'role' => null])
            ->assertHasActionErrors(['email', 'password', 'role']);
        Livewire::test(ManageBranchStaff::class)
            ->callAction('hire', ['name' => 'Carla', 'email' => 'c@manina.com', 'password' => 'cocina-segura-1', 'role' => 'waiter', 'starts_on' => '2026-03-06', 'ends_on' => '2026-03-01'])
            ->assertHasActionErrors(['ends_on']);

        $this->assertSame(1, User::query()->count());
    }

    public function test_manager_adds_someone_who_works_in_another_branch(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter, $this->other)->create();

        Livewire::test(ManageBranchStaff::class)
            ->callAction('addExisting', ['email' => $waiter->email, 'role' => StaffRole::Cashier->value, 'starts_on' => '2026-03-06', 'ends_on' => '2026-03-06'])
            ->assertHasNoActionErrors();

        $this->assertSame(2, $waiter->assignments()->count());
        $this->assertSame(StaffRole::Waiter, $waiter->fresh()->roleAt($this->other->id));
    }

    public function test_only_active_employees_can_be_added_by_email(): void
    {
        $emails = [User::factory()->admin()->create()->email, User::factory()->inactive()->create()->email, 'nadie@manina.com'];

        foreach ($emails as $email) {
            Livewire::test(ManageBranchStaff::class)
                ->callAction('addExisting', ['email' => $email, 'role' => StaffRole::Waiter->value])
                ->assertHasActionErrors(['email']);
        }
    }

    public function test_manager_cannot_appoint_managers(): void
    {
        Livewire::test(ManageBranchStaff::class)
            ->callAction('hire', ['name' => 'Socio', 'email' => 'socio@manina.com', 'password' => 'cocina-segura-1', 'role' => StaffRole::Manager->value])
            ->assertHasActionErrors(['role']);
        $this->assertThrows(
            fn () => app(StaffManager::class)->hire($this->branch(), ['name' => 'Socio', 'email' => 'socio@manina.com', 'password' => 'cocina-segura-1'], ['role' => StaffRole::Manager], $this->manager),
            AuthorizationException::class,
        );

        $this->assertDatabaseMissing('users', ['email' => 'socio@manina.com']);
    }

    public function test_manager_cannot_add_people_to_another_branch(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();

        $this->assertThrows(
            fn () => app(StaffManager::class)->assign($this->other, $waiter, ['role' => StaffRole::Waiter], $this->manager),
            AuthorizationException::class,
        );
    }

    public function test_manager_only_sees_and_removes_places_in_their_branch(): void
    {
        $shared = User::factory()->withRole(StaffRole::Waiter)->withRole(StaffRole::Waiter, $this->other)->create();
        [$here, $there] = [$shared->assignments()->firstWhere('branch_id', $this->branch()->id), $shared->assignments()->firstWhere('branch_id', $this->other->id)];

        Livewire::test(ManageBranchStaff::class)
            ->assertCanSeeTableRecords([$here])
            ->assertCanNotSeeTableRecords([$there])
            ->callAction(TestAction::make(DeleteAction::class)->table($here));

        $this->assertModelMissing($here);
        $this->assertModelExists($there);
        $this->assertModelExists($shared);
    }

    public function test_manager_cannot_touch_other_managers_nor_themselves(): void
    {
        $colleague = User::factory()->withRole(StaffRole::Manager)->create();

        foreach ([$colleague, $this->manager] as $user) {
            $assignment = $user->assignments()->sole();
            Livewire::test(ManageBranchStaff::class)
                ->assertActionHidden(TestAction::make(EditAction::class)->table($assignment))
                ->assertActionHidden(TestAction::make(DeleteAction::class)->table($assignment))
                ->assertActionHidden(TestAction::make('resetPassword')->table($assignment));
        }
    }

    public function test_manager_changes_the_role_of_their_staff_but_not_to_manager(): void
    {
        $assignment = User::factory()->withRole(StaffRole::Waiter)->create()->assignments()->sole();

        Livewire::test(ManageBranchStaff::class)
            ->callAction(TestAction::make(EditAction::class)->table($assignment), ['role' => StaffRole::Manager->value])
            ->assertHasFormErrors(['role']);
        Livewire::test(ManageBranchStaff::class)
            ->callAction(TestAction::make(EditAction::class)->table($assignment), ['role' => StaffRole::Cashier->value])
            ->assertHasNoFormErrors();

        $this->assertSame(StaffRole::Cashier, $assignment->refresh()->role);
    }

    /**
     * Otherwise a manager could enter another branch with the user of somebody they share.
     */
    public function test_password_is_only_changed_for_people_who_work_nowhere_else(): void
    {
        $ownWaiter = User::factory()->withRole(StaffRole::Waiter)->create();
        $shared = User::factory()->withRole(StaffRole::Waiter)->withRole(StaffRole::Manager, $this->other)->create();

        Livewire::test(ManageBranchStaff::class)
            ->assertActionHidden(TestAction::make('resetPassword')->table($shared->assignments()->firstWhere('branch_id', $this->branch()->id)))
            ->callAction(TestAction::make('resetPassword')->table($ownWaiter->assignments()->sole()), ['password' => 'otra-clave-segura-2'])
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('otra-clave-segura-2', $ownWaiter->refresh()->password));
    }
}
