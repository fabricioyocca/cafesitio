<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Product;
use App\Models\Subscriber;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_loads_with_an_empty_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Hecho para compartir.')
            ->assertSee('Estamos preparando la carta.')
            ->assertSee('Pronto vas a encontrar acá nuestras novedades.');
    }

    public function test_home_loads_with_seeded_content(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('Flat white')
            ->assertSee('Manina &amp; Orígenes', false)
            ->assertSee('/storage/gallery/', false);
    }

    public function test_seeding_twice_does_not_duplicate_content(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Product::query()->count());
        $this->assertSame(0, Subscriber::query()->count());
    }

    public function test_inactive_products_are_hidden(): void
    {
        Product::factory()->inactive()->create(['name' => 'Producto oculto']);
        Product::factory()->create(['name' => 'Producto visible']);

        $this->get('/')
            ->assertSee('Producto visible')
            ->assertDontSee('Producto oculto');
    }

    public function test_cached_content_survives_a_serializing_cache_store(): void
    {
        config(['cache.default' => 'file', 'cache.stores.file.path' => storage_path('framework/testing/cache-'.uniqid())]);
        Post::factory()->create(['title' => 'Novedad en caché', 'published_at' => '2026-03-05 10:00:00']);

        $this->get('/')->assertOk();

        $this->get('/')
            ->assertOk()
            ->assertSee('Novedad en caché')
            ->assertSee('datetime="2026-03-05"', false);
    }
}
