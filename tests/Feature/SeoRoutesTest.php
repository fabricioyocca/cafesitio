<?php

namespace Tests\Feature;

use Tests\TestCase;

class SeoRoutesTest extends TestCase
{
    public function test_sitemap_lists_the_home_page(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml');
        $response->assertSee('<loc>'.route('home').'</loc>', false);
    }

    public function test_robots_blocks_indexing_outside_production(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /');
    }

    public function test_robots_points_to_the_sitemap_in_production(): void
    {
        $this->app['env'] = 'production';

        $response = $this->get('/robots.txt');

        $response->assertSee('Sitemap: '.route('sitemap'));
        $response->assertSee('Disallow: /admin');
        $response->assertSee('Disallow: /pedidos');
    }
}
