<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ImageGenerator;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class GenerateImageWithAiTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.image_ai.credits_path' => null]);
    }

    public function test_button_is_disabled_without_api_key(): void
    {
        config(['services.image_ai.driver' => null]);

        Livewire::test(CreateProduct::class)
            ->assertActionDisabled(TestAction::make('generateImageWithAi')->schemaComponent('image'));
    }

    public function test_admin_can_generate_preview_and_accept_it(): void
    {
        config(['services.image_ai.driver' => 'fake']);
        $category = ProductCategory::factory()->create();
        $generateAction = TestAction::make('generateImageWithAi')->schemaComponent('image');

        $page = Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Latte', 'product_category_id' => $category->id, 'price' => 3500, 'image_alt' => 'Latte'])
            ->mountAction($generateAction)
            ->fillForm(['prompt' => 'Latte en taza de cerámica'])
            ->mountAction(TestAction::make('generatePreview')->schemaComponent('aiPreviewActions'));

        $preview = $page->get('mountedActions.0.data.preview');
        $this->assertStringStartsWith(ImageGenerator::PREVIEW_DIRECTORY.'/', $preview);

        $page->callMountedAction()->assertHasNoFormErrors();
        $page->call('create')->assertHasNoFormErrors();

        $product = Product::query()->where('name', 'Latte')->firstOrFail();
        $this->assertStringStartsWith('products/', $product->image);
        Storage::disk('public')->assertExists($product->image);
        Storage::disk('public')->assertMissing($preview);
    }

    public function test_accepting_without_a_preview_shows_an_error(): void
    {
        config(['services.image_ai.driver' => 'fake']);

        Livewire::test(CreateProduct::class)
            ->callAction(TestAction::make('generateImageWithAi')->schemaComponent('image'), data: ['prompt' => 'Algo'])
            ->assertHasFormErrors(['preview' => 'required']);
    }

    public function test_paths_that_were_not_uploaded_or_generated_are_rejected(): void
    {
        $category = ProductCategory::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Intento', 'product_category_id' => $category->id, 'price' => 1, 'image' => ['x' => 'settings/logo.webp'], 'image_alt' => 'x'])
            ->call('create')
            ->assertHasFormErrors(['image']);
    }
}
