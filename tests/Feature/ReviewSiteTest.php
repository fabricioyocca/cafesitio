<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_says_what_is_missing(): void
    {
        config(['backup.path' => sys_get_temp_dir().'/manina-sin-copias-'.getmypid(), 'app.url' => 'http://localhost']);
        User::factory()->create(['email' => 'admin@test.com']);

        $this->artisan('sitio:revisar')
            ->expectsOutputToContain('Poné en APP_URL el dominio final, con https.')
            ->expectsOutputToContain('Borrá los usuarios @test.com o @example.')
            ->assertFailed();

        rmdir(config('backup.path'));
    }
}
