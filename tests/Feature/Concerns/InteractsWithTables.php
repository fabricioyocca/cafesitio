<?php

namespace Tests\Feature\Concerns;

use App\Models\TableGuest;
use App\Models\TableSession;
use App\Services\TableAccess;
use Illuminate\Support\Str;

trait InteractsWithTables
{
    /**
     * Create a guest in the session and make the following requests from their phone.
     */
    private function actingAsNewGuest(?TableSession $session = null, string $name = 'Ana'): TableGuest
    {
        $token = Str::random(40);
        $guest = TableGuest::factory()
            ->withToken($token)
            ->for($session ?? TableSession::factory()->create(), 'session')
            ->create(['name' => $name]);

        $this->withCookie(TableAccess::COOKIE, $token);

        return $guest;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function tableRoute(string $name, TableGuest $guest, array $parameters = []): string
    {
        return route("table.{$name}", ['table' => $guest->session->table->token, ...$parameters]);
    }
}
