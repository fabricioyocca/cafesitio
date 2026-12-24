<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\DiningTables\Pages\ManageDiningTables;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\User;
use App\Services\QrCodeGenerator;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

class DiningTableManagementTest extends AdminTestCase
{
    public function test_admin_can_create_tables_and_each_gets_its_own_token(): void
    {
        foreach ([1, 2] as $number) {
            Livewire::test(ManageDiningTables::class)
                ->callAction(CreateAction::class, ['branch_id' => $this->branch()->id, 'number' => $number, 'sector' => 'Salón', 'is_active' => true])
                ->assertHasNoFormErrors();
        }

        $tokens = DiningTable::query()->pluck('token');
        $this->assertCount(2, $tokens->unique());
        $tokens->each(fn (string $token) => $this->assertSame(24, strlen($token)));
    }

    public function test_branches_can_repeat_table_numbers(): void
    {
        DiningTable::factory()->create(['number' => 4]);
        $other = Branch::factory()->create();

        Livewire::test(ManageDiningTables::class)
            ->callAction(CreateAction::class, ['branch_id' => $other->id, 'number' => 4, 'sector' => 'Salón', 'is_active' => true])
            ->assertHasNoFormErrors();

        $this->assertSame(1, $other->diningTables()->count());
    }

    public function test_table_number_cannot_be_repeated_in_another_sector(): void
    {
        DiningTable::factory()->create(['number' => 4, 'sector' => 'Salón']);

        Livewire::test(ManageDiningTables::class)
            ->callAction(CreateAction::class, ['branch_id' => $this->branch()->id, 'number' => 4, 'sector' => 'Vereda'])
            ->assertHasFormErrors(['number' => 'Ya existe una mesa con ese número en la sucursal.']);

        $this->assertDatabaseCount('dining_tables', 1);
    }

    public function test_regenerating_the_qr_disables_the_previous_one(): void
    {
        $table = DiningTable::factory()->create();
        $oldUrl = $table->menuUrl();

        Livewire::test(ManageDiningTables::class)
            ->callAction(TestAction::make('regenerateQr')->table($table));

        $this->get($oldUrl)->assertNotFound();
        $this->get($table->refresh()->menuUrl())->assertOk();
    }

    public function test_qr_preview_shows_the_address_of_the_table(): void
    {
        $table = DiningTable::factory()->create();

        Livewire::test(ManageDiningTables::class)
            ->mountAction(TestAction::make('viewQr')->table($table))
            ->assertMountedActionModalSee($table->menuUrl());
    }

    public function test_qr_preview_shows_the_code_only_while_the_table_is_open(): void
    {
        $openTable = TableSession::factory()->create(['code' => '4821'])->table;
        $closedTable = DiningTable::factory()->create();

        Livewire::test(ManageDiningTables::class)
            ->mountAction(TestAction::make('viewQr')->table($openTable))
            ->assertMountedActionModalSee('4821');
        Livewire::test(ManageDiningTables::class)
            ->mountAction(TestAction::make('viewQr')->table($closedTable))
            ->assertMountedActionModalSee('Mesa cerrada.');
    }

    public function test_table_with_history_cannot_be_deleted(): void
    {
        $used = TableSession::factory()->closed()->create()->table;
        $unused = DiningTable::factory()->create();

        Livewire::test(ManageDiningTables::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unused));
    }

    public function test_print_page_includes_the_qr_of_every_active_table(): void
    {
        $first = DiningTable::factory()->create(['number' => 1]);
        $second = DiningTable::factory()->create(['number' => 2]);
        DiningTable::factory()->inactive()->create(['number' => 3]);
        $qrCodes = app(QrCodeGenerator::class);

        $response = $this->get(route('filament.admin.qr.tables'));

        $response->assertOk();
        $response->assertSeeInOrder(['Mesa 1', $qrCodes->dataUri($first->menuUrl()), 'Mesa 2', $qrCodes->dataUri($second->menuUrl())], false);
        $response->assertDontSee('Mesa 3');
    }

    public function test_a_single_table_can_be_printed(): void
    {
        $table = DiningTable::factory()->create(['number' => 1]);
        DiningTable::factory()->create(['number' => 2]);

        $response = $this->get(route('filament.admin.qr.table', $table));

        $response->assertSee('Mesa 1');
        $response->assertDontSee('Mesa 2');
    }

    public function test_general_menu_qr_points_to_the_standalone_menu(): void
    {
        $response = $this->get(route('filament.admin.qr.menu'));

        $response->assertSee(app(QrCodeGenerator::class)->dataUri(route('menu')), false);
    }

    public function test_print_page_warns_when_the_address_is_not_https(): void
    {
        $this->get('http://localhost/admin/qr/carta')->assertSee('Solo para pruebas.');
        $this->get('https://manina.test/admin/qr/carta')->assertDontSee('Solo para pruebas.');
    }

    public function test_qr_print_pages_are_only_for_administrators(): void
    {
        DiningTable::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('filament.admin.qr.tables'))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('filament.admin.qr.tables'))->assertRedirect(route('filament.admin.auth.login'));
    }
}
