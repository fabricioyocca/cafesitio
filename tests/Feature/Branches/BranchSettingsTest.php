<?php

namespace Tests\Feature\Branches;

use App\Enums\StaffRole;
use App\Enums\TakeawayMode;
use App\Filament\Orders\Pages\BranchSettings;
use App\Models\Branch;
use App\Models\User;
use App\Services\PickupSchedule;
use App\Support\CurrentBranch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class BranchSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Branch $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-04 13:00:00'); // Wednesday, 10:00 in Argentina.
        $this->actingAs(User::factory()->withRole(StaffRole::Manager)->create());
        $this->other = Branch::factory()->create();
        $this->enterOrdersPanel();
    }

    public function test_manager_changes_hours_and_closed_dates_of_their_branch_only(): void
    {
        $this->assertNull($this->problem($this->branch(), '2026-03-06 15:00'));

        Livewire::test(BranchSettings::class)
            ->assertSchemaStateSet(['pickup_hours.7.until' => '14:00'])
            ->set('data.address', 'Alvear 550')
            ->set('data.pickup_hours.5.from', '10:00')
            ->set('data.pickup_hours.5.until', '13:00')
            ->set('data.pickup_hours.6.is_open', false)
            ->set('data.closed_dates', [['date' => '2020-03-09', 'every_year' => true, 'reason' => 'Aniversario']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Alvear 550', $this->branch()->address);
        $this->assertSame('Los viernes se puede retirar de 10:00 a 13:00.', $this->problem($this->branch(), '2026-03-06 15:00'));
        $this->assertSame('El 07/03 no abrimos. Elegí otro día.', $this->problem($this->branch(), '2026-03-07 11:00'));
        $this->assertSame('El 09/03 no abrimos. Elegí otro día.', $this->problem($this->branch(), '2026-03-09 11:00'));
        $this->assertNull($this->problem($this->branch(), '2026-03-10 11:00'));
        $this->assertNull($this->problem($this->other, '2026-03-06 15:00'));
    }

    public function test_manager_cannot_rename_or_publish_the_branch(): void
    {
        $before = $this->branch()->only(['name', 'slug', 'is_public']);

        Livewire::test(BranchSettings::class)
            ->set('data.name', 'Otro nombre')
            ->set('data.slug', 'otra')
            ->set('data.is_public', false)
            ->call('save');

        $this->assertSame($before, $this->branch()->only(['name', 'slug', 'is_public']));
    }

    public function test_closing_time_has_to_be_after_opening(): void
    {
        Livewire::test(BranchSettings::class)
            ->set('data.pickup_hours.1.from', '18:00')
            ->set('data.pickup_hours.1.until', '09:00')
            ->call('save')
            ->assertHasFormErrors(['pickup_hours.1.until']);
    }

    private function problem(Branch $branch, string $localTime): ?string
    {
        return app(CurrentBranch::class)->runFor($branch, fn (): ?string => app(PickupSchedule::class)->problem(
            Carbon::parse($localTime, config('ordering.timezone')),
            TakeawayMode::OnRequest,
        ));
    }
}
