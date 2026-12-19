<?php

namespace Tests\Feature;

use App\Services\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_png_is_stored_as_webp_with_a_thumbnail(): void
    {
        $path = $this->storeFakeImage('foto.png', 300, 200, 'tests');

        Storage::disk('public')->assertExists([$path, ImageProcessor::thumbnailPath($path)]);
        $this->assertSame(IMAGETYPE_WEBP, getimagesize(Storage::disk('public')->path($path))[2]);
        $this->assertSame(300, getimagesize(Storage::disk('public')->path($path))[0], 'Small images are not upscaled.');
    }

    public function test_files_that_are_not_images_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ImageProcessor::class)->store(UploadedFile::fake()->create('virus.php', 1, 'text/plain')->getRealPath(), 'tests');
    }

    public function test_delete_never_touches_bundled_assets(): void
    {
        Storage::disk('public')->put('assets/images/logo.webp', 'x');

        app(ImageProcessor::class)->delete('assets/images/logo.webp');
        app(ImageProcessor::class)->delete('../.env');

        Storage::disk('public')->assertExists('assets/images/logo.webp');
    }

    private function storeFakeImage(string $name, int $width, int $height, string $directory): string
    {
        $file = UploadedFile::fake()->image($name, $width, $height);

        return app(ImageProcessor::class)->store($file->getRealPath(), $directory);
    }
}
