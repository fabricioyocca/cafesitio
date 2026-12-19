<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ImageProcessor;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class ProductManagementTest extends AdminTestCase
{
    public function test_admin_can_create_a_product_with_an_image_converted_to_webp(): void
    {
        $category = ProductCategory::factory()->create(['name' => 'Café']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Cortado',
                'product_category_id' => $category->id,
                'description' => 'Espresso con un toque de leche.',
                'price' => 3200,
                'image' => UploadedFile::fake()->image('cortado.jpg', 2400, 1600),
                'image_alt' => 'Cortado en taza de vidrio',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Cortado')->firstOrFail();

        $this->assertStringEndsWith('.webp', $product->image);
        Storage::disk('public')->assertExists([$product->image, ImageProcessor::thumbnailPath($product->image)]);
        $this->assertSame(ImageProcessor::MAX_WIDTH, getimagesize(Storage::disk('public')->path($product->image))[0]);
        $this->assertSame(ImageProcessor::THUMBNAIL_WIDTH, getimagesize(Storage::disk('public')->path(ImageProcessor::thumbnailPath($product->image)))[0]);
    }

    public function test_product_requires_name_category_and_price(): void
    {
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => null, 'product_category_id' => null, 'price' => null])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'product_category_id' => 'required', 'price' => 'required']);
    }

    public function test_images_larger_than_five_megabytes_are_rejected(): void
    {
        $category = ProductCategory::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Pesado',
                'product_category_id' => $category->id,
                'price' => 100,
                'image' => UploadedFile::fake()->image('enorme.jpg')->size(6000),
                'image_alt' => 'Foto enorme',
            ])
            ->call('create')
            ->assertHasFormErrors(['image']);

        $this->assertDatabaseMissing('products', ['name' => 'Pesado']);
    }

    public function test_files_that_are_not_images_are_rejected(): void
    {
        $category = ProductCategory::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Falso',
                'product_category_id' => $category->id,
                'price' => 100,
                'image' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
                'image_alt' => 'No es una imagen',
            ])
            ->call('create')
            ->assertHasFormErrors(['image']);
    }

    public function test_replacing_the_image_deletes_the_previous_files(): void
    {
        $product = Product::factory()->create();
        $oldPath = $this->storeFakeImage('vieja.png', 800, 600, 'products');
        $product->update(['image' => $oldPath, 'image_alt' => 'Vieja']);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['image' => [UploadedFile::fake()->image('nueva.jpg', 900, 700)], 'image_alt' => 'Nueva'])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertNotSame($oldPath, $product->image);
        Storage::disk('public')->assertMissing([$oldPath, ImageProcessor::thumbnailPath($oldPath)]);
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_deleting_a_product_deletes_its_image_files(): void
    {
        $path = $this->storeFakeImage('foto.jpg', 800, 600, 'products');
        $product = Product::factory()->create(['image' => $path, 'image_alt' => 'Foto']);

        Livewire::test(ListProducts::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($product));

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing([$path, ImageProcessor::thumbnailPath($path)]);
    }

    public function test_products_can_be_reordered(): void
    {
        [$first, $second] = Product::factory()->count(2)->sequence(['sort_order' => 0], ['sort_order' => 1])->create();

        Livewire::test(ListProducts::class)
            ->call('reorderTable', [(string) $second->id, (string) $first->id]);

        $this->assertSame([$second->id, $first->id], Product::query()->orderBy('sort_order')->pluck('id')->all());
    }

    public function test_saving_a_product_refreshes_the_public_menu(): void
    {
        $this->get('/')->assertDontSee('Submarino');

        $category = ProductCategory::factory()->create();
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Submarino', 'product_category_id' => $category->id, 'price' => 4100, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->get('/')->assertSee('Submarino');
    }

    private function storeFakeImage(string $name, int $width, int $height, string $directory): string
    {
        $file = UploadedFile::fake()->image($name, $width, $height);

        return app(ImageProcessor::class)->store($file->getRealPath(), $directory);
    }
}
