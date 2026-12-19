<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use App\Models\Product;
use App\Models\SiteSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GenerateSiteImagesCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $creditsPath;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::preventStrayRequests();
        $this->creditsPath = tempnam(sys_get_temp_dir(), 'credits');
        config(['services.image_ai.credits_path' => $this->creditsPath]);
    }

    protected function tearDown(): void
    {
        @unlink($this->creditsPath);

        parent::tearDown();
    }

    public function test_it_fails_cleanly_without_an_api_key(): void
    {
        config(['services.image_ai.driver' => null]);
        Product::factory()->create(['image' => null]);

        $this->artisan('imagenes:generar', ['--no-interaction' => true])
            ->expectsOutputToContain('IMAGE_AI_API_KEY')
            ->assertFailed();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_it_fills_empty_images_and_records_credits(): void
    {
        config(['services.image_ai.driver' => 'fake']);
        SiteSection::factory()->create(['key' => 'hero', 'name' => 'Hero', 'image' => null]);
        $withoutImage = Product::factory()->create(['name' => 'Cortado', 'image' => null]);
        $withImage = Product::factory()->create(['image' => 'products/subida.webp']);

        $this->artisan('imagenes:generar', ['--solo' => ['hero', 'productos', 'galeria'], '--galeria' => 2])
            ->expectsConfirmation('Se van a generar 4 imágenes con el servicio de IA (puede tener costo). ¿Continuar?', 'yes')
            ->assertSuccessful();

        $this->assertNotNull(SiteSection::query()->where('key', 'hero')->value('image'));
        Storage::disk('public')->assertExists($withoutImage->refresh()->image);
        $this->assertSame('products/subida.webp', $withImage->refresh()->image);
        $this->assertSame(2, GalleryImage::query()->count());
        $this->assertSame(4, substr_count(file_get_contents($this->creditsPath), PHP_EOL));
        $this->assertStringContainsString('Producto: Cortado', file_get_contents($this->creditsPath));
    }

    public function test_simulation_does_not_generate_anything(): void
    {
        config(['services.image_ai.driver' => null]);
        Product::factory()->create(['name' => 'Medialuna', 'image' => null]);

        $this->artisan('imagenes:generar', ['--simular' => true])
            ->expectsOutputToContain('Producto: Medialuna')
            ->assertSuccessful();

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_unknown_groups_are_rejected(): void
    {
        $this->artisan('imagenes:generar', ['--solo' => ['logos']])->assertExitCode(2);
    }
}
