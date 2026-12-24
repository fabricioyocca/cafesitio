<?php

namespace Tests\Feature\Admin;

use App\Enums\TakeawayMode;
use App\Filament\Pages\Settings;
use App\Filament\Resources\SiteSections\Pages\EditSiteSection;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Services\PickupSchedule;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

class SiteSettingsTest extends AdminTestCase
{
    public function test_admin_can_update_contact_details_and_hours(): void
    {
        Livewire::test(Settings::class)
            ->fillForm([
                'tagline' => 'Cocina y café',
                'whatsapp' => '+54 9 11 5555-0000',
                'address' => 'Calle Falsa 123',
                'city' => 'Rosario',
                'map_query' => 'Calle Falsa 123, Rosario',
                'hours' => [['days' => 'Todos los días', 'time' => '8:00 — 21:00']],
                'socials' => [['network' => 'instagram', 'label' => 'Instagram', 'handle' => '@maninacocina', 'url' => 'https://www.instagram.com/maninacocina/']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Rosario', SiteSetting::current()->city);

        $this->get('/')
            ->assertSee('Calle Falsa 123')
            ->assertSee('Todos los días')
            ->assertSee('https://wa.me/5491155550000', false)
            ->assertSee('output=embed', false);
    }

    public function test_admin_changes_pickup_hours_and_closed_dates(): void
    {
        $this->travelTo('2026-03-04 13:00:00'); // Wednesday, 10:00 in Argentina.
        $friday = Carbon::parse('2026-03-06 15:00', config('ordering.timezone'));
        $this->assertNull(app(PickupSchedule::class)->problem($friday, TakeawayMode::OnRequest));

        Livewire::test(Settings::class)
            ->assertSchemaStateSet(['pickup_hours.7.until' => '14:00'])
            ->set('data.pickup_hours.5.from', '10:00')
            ->set('data.pickup_hours.5.until', '13:00')
            ->set('data.pickup_hours.6.is_open', false)
            ->set('data.closed_dates', [['date' => '2020-03-09', 'every_year' => true, 'reason' => 'Aniversario']])
            ->call('save')
            ->assertHasNoFormErrors();

        $problem = fn (string $date): ?string => app(PickupSchedule::class)->problem(Carbon::parse($date, config('ordering.timezone')), TakeawayMode::OnRequest);
        $this->assertSame('Los viernes se puede retirar de 10:00 a 13:00.', $problem('2026-03-06 15:00'));
        $this->assertSame('El 07/03 no abrimos. Elegí otro día.', $problem('2026-03-07 11:00'));
        $this->assertSame('El 09/03 no abrimos. Elegí otro día.', $problem('2026-03-09 11:00'));
        $this->assertNull($problem('2026-03-10 11:00'));
    }

    public function test_closing_time_has_to_be_after_opening(): void
    {
        Livewire::test(Settings::class)
            ->set('data.pickup_hours.1.from', '18:00')
            ->set('data.pickup_hours.1.until', '09:00')
            ->call('save')
            ->assertHasFormErrors(['pickup_hours.1.until']);
    }

    public function test_admin_can_edit_a_section_text(): void
    {
        $section = SiteSection::factory()->create(['key' => 'identity', 'name' => 'Identidad', 'title' => 'Viejo título']);

        Livewire::test(EditSiteSection::class, ['record' => $section->getRouteKey()])
            ->fillForm(['title' => 'Cocinamos con tiempo.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertSee('Cocinamos con tiempo.');
    }
}
