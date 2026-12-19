<?php

namespace Database\Seeders;

use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Services\ImageProcessor;
use App\Support\DefaultContent;
use App\Support\SiteContent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Fills the site with the initial MANINA content, copying the bundled images
 * to the public disk so they can be replaced or deleted from the panel.
 * Running it again does not duplicate content.
 */
class SiteContentSeeder extends Seeder
{
    /** @var array<string, string> */
    private array $storedImages = [];

    public function __construct(private ImageProcessor $images) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedSettings();
        $this->seedSections();
        $this->seedProducts();
        $this->seedPosts();
        $this->seedGallery();

        SiteContent::flush();
    }

    private function seedSettings(): void
    {
        if (SiteSetting::query()->exists()) {
            return;
        }

        $defaults = DefaultContent::settings();

        SiteSetting::query()->create([
            'tagline' => $defaults['tagline'],
            'phone' => $defaults['phone'],
            'whatsapp' => $defaults['whatsapp'],
            'email' => $defaults['email'],
            'address' => $defaults['address'],
            'city' => $defaults['city'],
            'map_query' => $defaults['map_query'],
            'hours' => $defaults['hours'],
            'socials' => $defaults['socials'],
        ]);
    }

    private function seedSections(): void
    {
        $names = [
            'hero' => 'Portada (hero)',
            'identity' => 'Identidad',
            'space' => 'El espacio',
            'social' => 'Franja de redes',
            'location' => 'Ubicación y horarios',
            'footer' => 'Footer y newsletter',
        ];

        foreach (DefaultContent::sections() as $key => $section) {
            if (SiteSection::query()->where('key', $key)->exists()) {
                continue;
            }

            SiteSection::query()->create([
                'key' => $key,
                'name' => $names[$key] ?? ucfirst($key),
                'eyebrow' => $section['eyebrow'],
                'title' => $section['title'],
                'body' => $section['body'],
                'image' => $this->storeImage($section['image'], 'sections'),
                'image_alt' => $section['image_alt'],
                'secondary_image' => $this->storeImage($section['secondary_image'] ?? null, 'sections'),
                'secondary_image_alt' => $section['secondary_image_alt'] ?? null,
            ]);
        }
    }

    private function seedProducts(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        $categories = [];

        foreach (DefaultContent::products() as $index => $product) {
            $categories[$product['category']] ??= ProductCategory::query()->firstOrCreate(
                ['name' => $product['category']],
                ['slug' => Str::slug($product['category']), 'sort_order' => count($categories)],
            );

            Product::query()->create([
                'product_category_id' => $categories[$product['category']]->id,
                'name' => $product['name'],
                'description' => $product['description'],
                'price' => $product['price'],
                'image' => $this->storeImage($product['image'], 'products'),
                'image_alt' => $product['image_alt'],
                'is_featured' => $product['is_featured'],
                'is_active' => true,
                'sort_order' => $index,
            ]);
        }
    }

    private function seedPosts(): void
    {
        if (Post::query()->exists()) {
            return;
        }

        foreach (DefaultContent::posts() as $post) {
            Post::query()->create([
                'title' => $post['title'],
                'slug' => Str::slug($post['title']),
                'excerpt' => $post['excerpt'],
                'body' => $post['body'],
                'image' => $this->storeImage($post['image'], 'posts'),
                'image_alt' => $post['image_alt'],
                'published_at' => now()->subDays($post['days_ago']),
                'is_published' => true,
            ]);
        }
    }

    private function seedGallery(): void
    {
        if (GalleryImage::query()->exists()) {
            return;
        }

        foreach (DefaultContent::gallery() as $index => $photo) {
            GalleryImage::query()->create([
                'image' => $this->storeImage($photo['image'], 'gallery'),
                'alt' => $photo['alt'],
                'category' => $photo['category'],
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Copy a bundled asset to the public disk as WebP. Each asset is copied once per directory.
     */
    private function storeImage(?string $assetPath, string $directory): ?string
    {
        if (blank($assetPath) || ! is_file(public_path($assetPath))) {
            return null;
        }

        return $this->storedImages["{$directory}:{$assetPath}"] ??= $this->images->store(public_path($assetPath), $directory);
    }
}
