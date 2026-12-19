<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_renders_every_section(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSeeInOrder([
            'id="inicio"',
            'id="manina"',
            'id="carta"',
            'id="novedades"',
            'id="galeria"',
            'id="espacio"',
            'id="contacto"',
            'id="newsletter"',
        ], false);
        $response->assertSee('data-hero-wordmark', false);
        $response->assertSee('Hecho para compartir.');
        $response->assertSee('Para todos los días.');
        $response->assertSee('@maninacocina');
    }

    public function test_home_page_shows_menu_prices_formatted(): void
    {
        $response = $this->get('/');

        $response->assertSee('Flat white');
        $response->assertSee('$&nbsp;3.900', false);
    }

    public function test_home_page_no_longer_ships_the_3d_scene(): void
    {
        $response = $this->get('/');

        $response->assertDontSee('coffee-scene', false);
        $response->assertDontSee('data-frame-sequence', false);
    }

    public function test_every_image_has_alt_text(): void
    {
        $html = $this->get('/')->getContent();

        preg_match_all('/<img\b[^>]*>/i', $html, $images);

        $this->assertNotEmpty($images[0]);
        foreach ($images[0] as $image) {
            $this->assertMatchesRegularExpression('/\salt="/', $image, "Imagen sin alt: {$image}");
        }
    }

    public function test_home_page_includes_seo_metadata(): void
    {
        $response = $this->get('/');

        $response->assertSee('<meta property="og:title"', false);
        $response->assertSee('<link rel="canonical"', false);
        $response->assertSee('application/ld+json', false);
    }
}
