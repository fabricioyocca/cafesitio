<?php

namespace Tests\Feature\Admin;

use App\Enums\StaffRole;
use App\Filament\Resources\Staff\Pages\ManageStaff;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

class StaffManagementTest extends AdminTestCase
{
    public function test_admin_creates_a_staff_member_who_is_not_an_administrator(): void
    {
        Livewire::test(ManageStaff::class)
            ->callAction(CreateAction::class, [
                'name' => 'Carla',
                'email' => 'Carla@Manina.com',
                'role' => StaffRole::Kitchen,
                'password' => 'cocina-segura-1',
            ])
            ->assertHasNoFormErrors();

        $carla = User::query()->where('email', 'carla@manina.com')->sole();
        $this->assertSame(StaffRole::Kitchen, $carla->role);
        $this->assertFalse($carla->is_admin);
        $this->assertTrue(Hash::check('cocina-segura-1', $carla->password));
    }

    public function test_weak_password_and_missing_role_are_rejected(): void
    {
        Livewire::test(ManageStaff::class)
            ->callAction(CreateAction::class, ['name' => 'Carla', 'email' => 'carla@manina.com', 'role' => null, 'password' => 'corta'])
            ->assertHasFormErrors(['role', 'password']);
    }

    public function test_editing_without_a_password_keeps_the_current_one(): void
    {
        $user = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)
            ->callAction(TestAction::make(EditAction::class)->table($user), ['role' => StaffRole::Cashier, 'password' => ''])
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame(StaffRole::Cashier, $user->role);
        $this->assertTrue(Hash::check('password', $user->password));
    }

    public function test_administrators_are_not_listed(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)
            ->assertCanSeeTableRecords([$waiter])
            ->assertCanNotSeeTableRecords([$this->admin]);
    }

    public function test_removing_someone_ends_their_access(): void
    {
        $waiter = User::factory()->withRole(StaffRole::Waiter)->create();

        Livewire::test(ManageStaff::class)->callAction(TestAction::make(DeleteAction::class)->table($waiter));

        $this->assertModelMissing($waiter);
    }
}
