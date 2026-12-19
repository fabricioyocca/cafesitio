<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Models\GalleryImage;
use App\Services\ImageProcessor;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class GalleryManagementTest extends AdminTestCase
{
    public function test_admin_can_upload_several_photos_at_once(): void
    {
        Livewire::test(ManageGalleryImages::class)
            ->callAction('uploadMany', data: [
                'photos' => [
                    UploadedFile::fake()->image('uno.jpg', 1200, 1200),
                    UploadedFile::fake()->image('dos.png', 900, 900),
                    UploadedFile::fake()->image('tres.webp', 700, 700),
                ],
                'alt' => 'Platos de la semana',
                'category' => 'Cocina',
            ])
            ->assertHasNoFormErrors();

        $photos = GalleryImage::query()->orderBy('sort_order')->get();
        $this->assertCount(3, $photos);
        $this->assertSame([1, 2, 3], $photos->pluck('sort_order')->all());
        foreach ($photos as $photo) {
            $this->assertStringEndsWith('.webp', $photo->image);
            Storage::disk('public')->assertExists([$photo->image, ImageProcessor::thumbnailPath($photo->image)]);
        }
        $this->get('/')->assertSee('Platos de la semana');
    }

    public function test_deleting_photos_removes_their_files(): void
    {
        $photos = collect(range(1, 2))->map(fn (int $index) => GalleryImage::factory()->create([
            'image' => $this->storeFakeImage("foto{$index}.jpg", 600, 600, 'gallery'),
        ]));
        $single = GalleryImage::factory()->create([
            'image' => $this->storeFakeImage('sola.jpg', 600, 600, 'gallery'),
        ]);

        Livewire::test(ManageGalleryImages::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($single))
            ->selectTableRecords($photos->pluck('id')->all())
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        $this->assertDatabaseCount('gallery_images', 0);
        foreach ([...$photos->pluck('image'), $single->image] as $path) {
            Storage::disk('public')->assertMissing([$path, ImageProcessor::thumbnailPath($path)]);
        }
    }

    public function test_photos_can_be_reordered_by_dragging(): void
    {
        [$first, $second, $third] = GalleryImage::factory()->count(3)->sequence(['sort_order' => 0], ['sort_order' => 1], ['sort_order' => 2])->create();

        Livewire::test(ManageGalleryImages::class)
            ->call('reorderTable', [(string) $third->id, (string) $first->id, (string) $second->id]);

        $this->assertSame([$third->id, $first->id, $second->id], GalleryImage::query()->orderBy('sort_order')->pluck('id')->all());
    }

    private function storeFakeImage(string $name, int $width, int $height, string $directory): string
    {
        $file = UploadedFile::fake()->image($name, $width, $height);

        return app(ImageProcessor::class)->store($file->getRealPath(), $directory);
    }
}
