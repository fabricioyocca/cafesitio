<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_renders_brand_sections(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Un lugar para');
        $response->assertSee('data-frame-sequence', false);
        $response->assertSee('data-frame-count="24"', false);
        $response->assertSee('data-frame-toggle', false);
        $response->assertSee('coffee_0024.png');
        $response->assertSee('Hecho para');
        $response->assertSee('Calidez en');
        $response->assertSee('maninacocina');
    }
}
