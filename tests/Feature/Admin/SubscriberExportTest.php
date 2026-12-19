<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Subscribers\Pages\ManageSubscribers;
use App\Models\Subscriber;

class SubscriberExportTest extends AdminTestCase
{
    public function test_subscribers_are_exported_as_csv(): void
    {
        Subscriber::factory()->create(['email' => 'ana@ejemplo.com']);
        Subscriber::factory()->create(['email' => '=cmd@ejemplo.com']);

        $response = ManageSubscribers::exportCsv();
        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringStartsWith("\xEF\xBB\xBFemail,fecha_suscripcion", $csv);
        $this->assertStringContainsString('ana@ejemplo.com', $csv);
        $this->assertStringContainsString("'=cmd@ejemplo.com", $csv);
    }

    public function test_export_action_is_available_in_the_panel(): void
    {
        $this->get('/admin/newsletter')->assertOk()->assertSee('Exportar CSV');
    }
}
