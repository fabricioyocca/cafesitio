<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Branches\Pages\CreateBranch;
use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Models\Branch;
use App\Models\DiningTable;
use Filament\Actions\DeleteAction;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;

class BranchManagementTest extends AdminTestCase
{
    public function test_admin_adds_a_branch_and_it_has_its_own_panel(): void
    {
        Livewire::test(CreateBranch::class)
            ->fillForm(['name' => 'Alvear', 'slug' => 'alvear', 'address' => 'Alvear 550'])
            ->call('create')
            ->assertHasNoFormErrors();

        $branch = Branch::query()->sole();
        $this->assertFalse($branch->is_public);
        Livewire::test(ListBranches::class)->assertSee('Alvear 550')->assertTableActionHasUrl('enter', url('/pedidos/alvear'), $branch);
        $this->get('/pedidos/alvear')->assertOk()->assertSee('Alvear');
    }

    #[TestWith(['elegir'])]
    #[TestWith(['login'])]
    #[TestWith(['compra'])]
    #[TestWith(['Con Espacios'])]
    #[TestWith(['../admin'])]
    #[TestWith(['ocupada'])]
    public function test_address_that_would_not_work_is_rejected(string $slug): void
    {
        Branch::factory()->create(['slug' => 'ocupada']);

        Livewire::test(CreateBranch::class)
            ->fillForm(['name' => 'Alvear', 'slug' => $slug])
            ->call('create')
            ->assertHasFormErrors(['slug']);
    }

    public function test_only_a_branch_that_was_never_used_can_be_deleted(): void
    {
        $used = DiningTable::factory()->create()->branch;
        $unused = Branch::factory()->create();

        Livewire::test(EditBranch::class, ['record' => $used->id])->assertActionHidden(DeleteAction::class);
        Livewire::test(EditBranch::class, ['record' => $unused->id])->callAction(DeleteAction::class);

        $this->assertModelMissing($unused);
    }

    public function test_editing_keeps_what_was_not_changed(): void
    {
        $branch = Branch::factory()->create(['closed_dates' => [['date' => '2026-12-25', 'every_year' => true, 'reason' => 'Navidad']]]);

        Livewire::test(EditBranch::class, ['record' => $branch->id])->fillForm(['phone' => '385 555-0000'])->call('save')->assertHasNoFormErrors();

        $branch->refresh();
        $this->assertSame('385 555-0000', $branch->phone);
        $this->assertSame('Navidad', $branch->closedDates()[0]['reason']);
    }
}
