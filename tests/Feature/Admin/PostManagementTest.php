<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Models\Post;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

class PostManagementTest extends AdminTestCase
{
    public function test_admin_can_publish_a_post_with_an_image(): void
    {
        Livewire::test(CreatePost::class)
            ->fillForm([
                'title' => 'Llegaron las tortas de otoño',
                'excerpt' => 'Calabaza, nuez y especias.',
                'is_published' => true,
                'published_at' => now()->subHour(),
                'image' => UploadedFile::fake()->image('torta.jpg', 1000, 1200),
                'image_alt' => 'Torta de calabaza',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::query()->firstOrFail();
        $this->assertNotEmpty($post->slug);
        Storage::disk('public')->assertExists($post->image);
        $this->get('/')->assertSee('Llegaron las tortas de otoño');
    }

    public function test_drafts_and_scheduled_posts_stay_hidden(): void
    {
        Post::factory()->draft()->create(['title' => 'Borrador secreto']);
        Post::factory()->scheduled()->create(['title' => 'Anuncio futuro']);

        $this->get('/')
            ->assertDontSee('Borrador secreto')
            ->assertDontSee('Anuncio futuro');
    }

    public function test_admin_can_unpublish_a_post(): void
    {
        $post = Post::factory()->create(['title' => 'Se va']);

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['is_published' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/')->assertDontSee('Se va');
    }

    public function test_deleting_a_post_deletes_its_image(): void
    {
        $post = Post::factory()->create();
        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm(['image' => UploadedFile::fake()->image('a.png', 700, 500), 'image_alt' => 'A'])
            ->call('save');
        $path = $post->refresh()->image;

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])->callAction('delete');

        $this->assertModelMissing($post);
        Storage::disk('public')->assertMissing($path);
    }
}
