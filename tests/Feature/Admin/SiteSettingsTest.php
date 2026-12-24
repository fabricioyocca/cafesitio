<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings;
use App\Filament\Resources\SiteSections\Pages\EditSiteSection;
use App\Models\SiteSection;
use App\Models\SiteSetting;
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
