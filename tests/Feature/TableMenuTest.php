<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_qr_address_shows_the_menu_of_its_own_table(): void
    {
        Product::factory()->create(['name' => 'Flat white']);
        $table = DiningTable::factory()->create(['number' => 5, 'sector' => 'Vereda']);
        DiningTable::factory()->create(['number' => 8]);

        $response = $this->get($table->menuUrl());

        $response->assertOk();
        $response->assertSee('Mesa 5');
        $response->assertSee('Vereda');
        $response->assertSee('Flat white');
        $response->assertDontSee('Mesa 8');
    }

    public function test_table_cannot_be_opened_by_its_id_or_number(): void
    {
        $table = DiningTable::factory()->create(['number' => 5]);

        $this->get("/mesa/{$table->id}")->assertNotFound();
        $this->get('/mesa/5')->assertNotFound();
    }

    public function test_inactive_table_returns_404(): void
    {
        $table = DiningTable::factory()->inactive()->create();

        $this->get($table->menuUrl())->assertNotFound();
    }

    public function test_table_page_keeps_its_token_private(): void
    {
        $table = DiningTable::factory()->create();

        $response = $this->get($table->menuUrl());

        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $response->assertHeader('Referrer-Policy', 'same-origin');
        $response->assertHeader('Cache-Control', 'no-store, private');
        $response->assertSee('<link rel="canonical" href="'.route('menu').'">', false);
        $response->assertDontSee($table->token);
    }
}
