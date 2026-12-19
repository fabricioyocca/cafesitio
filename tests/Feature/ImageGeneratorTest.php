<?php

namespace Tests\Feature;

use App\Services\ImageGeneration\ImageGenerationException;
use App\Services\ImageGenerator;
use App\Services\ImageProcessor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageGeneratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Http::preventStrayRequests();
        config(['services.image_ai.credits_path' => null]);
    }

    public function test_it_is_disabled_without_driver_or_api_key(): void
    {
        config(['services.image_ai.driver' => null]);
        $this->assertFalse(app(ImageGenerator::class)->isEnabled());

        config(['services.image_ai.driver' => 'openai', 'services.image_ai.api_key' => '']);
        $generator = app(ImageGenerator::class);
        $this->assertFalse($generator->isEnabled());

        $this->expectException(ImageGenerationException::class);
        $generator->generateAndStore('Café', 'products');
    }

    public function test_openai_driver_sends_the_documented_request_and_stores_webp(): void
    {
        $this->useOpenAi();
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode($this->samplePng())]]])]);

        $path = app(ImageGenerator::class)->generateAndStore('Taza de café', 'products', 'square');

        Storage::disk('public')->assertExists([$path, ImageProcessor::thumbnailPath($path)]);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.openai.com/v1/images/generations'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $request['model'] === 'gpt-image-2.6-flare'
                && $request['size'] === '1024x1024'
                && $request['n'] === 1
                && str_contains($request['prompt'], 'Taza de café')
                && str_contains($request['prompt'], 'Sin texto, sin letras, sin logos');
        });
    }

    public function test_api_errors_become_friendly_messages(): void
    {
        $this->useOpenAi();
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'Incorrect API key']], 401)]);

        $this->expectExceptionObject(new ImageGenerationException('La clave IMAGE_AI_API_KEY no es válida.'));

        app(ImageGenerator::class)->generateAndStore('Café', 'products');
    }

    public function test_timeouts_are_reported_without_breaking(): void
    {
        $this->useOpenAi();
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        try {
            app(ImageGenerator::class)->generateAndStore('Café', 'products');
            $this->fail('Expected an ImageGenerationException.');
        } catch (ImageGenerationException $exception) {
            $this->assertStringContainsString('no respondió a tiempo', $exception->getMessage());
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_previews_are_moved_to_their_final_directory_when_accepted(): void
    {
        config(['services.image_ai.driver' => 'fake']);
        $generator = app(ImageGenerator::class);

        $preview = $generator->generatePreview('Medialunas');
        $this->assertStringStartsWith(ImageGenerator::PREVIEW_DIRECTORY.'/', $preview);

        $path = $generator->acceptPreview($preview, 'products');

        Storage::disk('public')->assertExists($path);
        Storage::disk('public')->assertMissing([$preview, ImageProcessor::thumbnailPath($preview)]);
    }

    public function test_accepting_a_path_outside_the_preview_folder_is_refused(): void
    {
        config(['services.image_ai.driver' => 'fake']);
        Storage::disk('public')->put('products/real.webp', 'x');

        $this->expectException(ImageGenerationException::class);

        app(ImageGenerator::class)->acceptPreview('products/real.webp', 'gallery');
    }

    public function test_credits_are_appended_to_the_credits_file(): void
    {
        config(['services.image_ai.driver' => 'fake', 'services.image_ai.model' => 'modelo-x']);
        $credits = tempnam(sys_get_temp_dir(), 'credits');
        file_put_contents($credits, "| Fecha |\n");
        config(['services.image_ai.credits_path' => $credits]);

        app(ImageGenerator::class)->recordCredit('Producto: Cortado', 'products/a.webp', "Cortado | con\nleche");

        $this->assertStringContainsString('| Producto: Cortado | `products/a.webp` | fake · modelo-x | Cortado / con leche |', file_get_contents($credits));
        unlink($credits);
    }

    private function useOpenAi(): void
    {
        config([
            'services.image_ai.driver' => 'openai',
            'services.image_ai.api_key' => 'test-key',
            'services.image_ai.model' => 'gpt-image-2.6-flare',
            'services.image_ai.timeout' => 5,
        ]);
    }

    private function samplePng(): string
    {
        $image = imagecreatetruecolor(64, 64);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }
}
