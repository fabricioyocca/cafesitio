<?php

namespace Tests\Feature\Admin;

use App\Enums\StaffRole;
use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Models\Branch;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

class StaffManagementTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $undoFake = Repeater::fake();
        $this->beforeApplicationDestroyed($undoFake);
    }

    public function test_admin_adds_an_employee_with_a_place_in_each_branch(): void
    {
        [$branch, $other] = Branch::factory(2)->create();

        Livewire::test(ManageStaff::class)
            ->callAction(CreateAction::class, [
                'name' => 'Carla',
                'email' => 'Carla@Manina.com',
                'password' => 'cocina-segura-1',
                'is_active' => true,
                'assignments' => [
                    ['branch_id' => $branch->id, 'role' => StaffRole::Manager->value],
                    ['branch_id' => $other->id, 'role' => StaffRole::Waiter->value, 'weekdays' => ['6']],
                ],
            ])
            ->assertHasNoFormErrors();

        $carla = User::query()->where('email', 'carla@manina.com')->sole();
        $this->assertFalse($carla->is_admin);
        $this->assertTrue($carla->is_active);
        $this->assertTrue(Hash::check('cocina-segura-1', $carla->password));
        $this->assertSame(StaffRole::Manager, $carla->roleAt($branch->id));
        $this->assertSame([6], $carla->assignments->firstWhere('branch_id', $other->id)->weekdays);
    }

    public function test_weak_password_and_missing_role_are_rejected(): void
    {
        Livewire::test(ManageStaff::class)
            ->callAction(CreateAction::class, [
                'name' => 'Carla', 'email' => 'carla@manina.com', 'password' => 'corta', 'assignments' => [['branch_id' => $this->branch()->id, 'role' => null]],
            ])
            ->assertHasFormErrors(['assignments.0.role', 'password']);
    }

    public function test_editing_without_a_password_keeps_the_current_one(): void
    {
        $user = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)
            ->callAction(TestAction::make(EditAction::class)->table($user), ['name' => 'Otro nombre', 'password' => ''])
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Otro nombre', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(StaffRole::Waiter, $user->roleAt($this->branch()->id));
    }

    public function test_administrators_are_not_listed(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)
            ->assertCanSeeTableRecords([$waiter])
            ->assertCanNotSeeTableRecords([$this->admin]);
    }

    public function test_deactivating_someone_ends_their_access_and_keeps_their_history(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)
            ->callAction(TestAction::make(EditAction::class)->table($waiter), ['is_active' => false])
            ->assertHasNoFormErrors();

        $this->assertFalse($waiter->refresh()->is_active);
        $this->assertFalse($waiter->canAccessTenant($this->branch()));
    }
}
