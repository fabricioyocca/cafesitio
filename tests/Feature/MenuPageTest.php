<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_page_lists_only_active_products_with_their_price(): void
    {
        $category = ProductCategory::factory()->create(['name' => 'Tostados']);
        Product::factory()->for($category, 'category')->create(['name' => 'Tostado mixto', 'price' => 5400]);
        Product::factory()->for($category, 'category')->inactive()->create(['name' => 'Fuera de carta']);

        $response = $this->get('/carta');

        $response->assertOk();
        $response->assertSee('Tostado mixto');
        $response->assertSee('$&nbsp;5.400', false);
        $response->assertDontSee('Fuera de carta');
    }

    public function test_menu_page_does_not_include_the_rest_of_the_site(): void
    {
        $response = $this->get('/carta');

        $response->assertDontSee('id="novedades"', false);
        $response->assertDontSee('id="newsletter"', false);
    }

    public function test_home_page_links_to_the_standalone_menu(): void
    {
        $this->get('/')->assertSee('href="'.route('menu').'"', false);
    }

    public function test_sitemap_lists_the_menu_page(): void
    {
        $this->get('/sitemap.xml')->assertSee('<loc>'.route('menu').'</loc>', false);
    }
}
