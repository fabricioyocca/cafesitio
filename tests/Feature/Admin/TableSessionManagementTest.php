<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Filament\Resources\DiningTables\Pages\ManageDiningTables;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Services\TableSessionManager;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

class TableSessionManagementTest extends AdminTestCase
{
    public function test_opening_a_table_shows_its_code(): void
    {
        $table = DiningTable::factory()->create(['number' => 5]);

        $component = Livewire::test(ManageDiningTables::class)->callAction(TestAction::make('openTable')->table($table));

        $session = $table->openSession()->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{4}$/', $session->code);
        $this->assertSame($this->admin->id, $session->opened_by);
        $component->assertNotified("Mesa 5 abierta. Código: {$session->code}")->assertSee($session->code);
    }

    public function test_opening_an_open_table_keeps_the_current_session(): void
    {
        $session = TableSession::factory()->create();

        $reopened = app(TableSessionManager::class)->open($session->table);

        $this->assertTrue($reopened->is($session));
    }

    public function test_closing_a_table_shows_what_was_ordered_and_allows_opening_it_again(): void
    {
        $session = TableSession::factory()->create();
        $guest = TableGuest::factory()->for($session, 'session')->create();
        Order::factory()->for($guest, 'guest')->create(['total' => 7000]);
        Order::factory()->for($guest, 'guest')->create(['total' => 9000, 'status' => OrderStatus::Cancelled]);
        $close = TestAction::make('closeTable')->table($session->table);

        Livewire::test(ManageDiningTables::class)
            ->mountAction($close)
            ->assertMountedActionModalSee("$\u{00A0}7.000")
            ->callMountedAction();

        $this->assertNull($session->table->openSession()->first());
        $this->assertNotNull($session->refresh()->closed_at);
        $this->assertNotNull(app(TableSessionManager::class)->open($session->table));
    }

    public function test_code_can_be_renewed(): void
    {
        $session = TableSession::factory()->create(['code' => '4821']);

        Livewire::test(ManageDiningTables::class)->callAction(TestAction::make('renewCode')->table($session->table));

        $this->assertNotSame('4821', $session->refresh()->code);
    }

    public function test_table_with_history_cannot_be_deleted(): void
    {
        $used = TableSession::factory()->closed()->create()->table;
        $unused = DiningTable::factory()->create();

        Livewire::test(ManageDiningTables::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
            ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unused));
    }
}
