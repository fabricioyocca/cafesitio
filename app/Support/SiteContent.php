<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Product;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use App\Services\ImageProcessor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the public site content from the database, cached, falling back to
 * DefaultContent for settings and sections that have not been created yet.
 */
class SiteContent
{
    public const CACHE_KEY = 'site-content';

    private const CACHE_SECONDS = 600;

    private const GALLERY_LIMIT = 8;

    private const POSTS_LIMIT = 3;

    /**
     * @return array{settings: array<string, mixed>, sections: array<string, array<string, mixed>>, products: list<array<string, mixed>>, categories: list<string>, posts: list<array<string, mixed>>, gallery: list<array<string, mixed>>}
     */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => (new self)->build());
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Public URL for a stored image path or a bundled asset path.
     */
    public static function imageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'assets/')) {
            return asset($path);
        }

        return Storage::disk(ImageProcessor::DISK)->url($path);
    }

    /**
     * @return array<string, mixed>
     */
    private function build(): array
    {
        if (! Schema::hasTable('site_sections')) {
            return $this->fromDefaults();
        }

        $products = Product::query()
            ->active()
            ->with('category')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Product $product) => $product->category?->sort_order ?? PHP_INT_MAX, SORT_NUMERIC)
            ->values()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'description' => (string) $product->description,
                'price' => (string) $product->price,
                'category' => $product->category?->name ?? 'Carta',
                'is_featured' => $product->is_featured,
                'takeaway_mode' => $product->takeaway_mode->value,
                'sold_out_on' => $product->sold_out_on?->toDateString(),
                ...$this->image($product->image, $product->image_alt),
            ])
            ->all();

        return [
            'settings' => $this->settings(),
            'sections' => $this->sections(),
            'products' => $products,
            'categories' => array_values(array_unique(array_column($products, 'category'))),
            'posts' => Post::query()
                ->published()
                ->latest('published_at')
                ->limit(self::POSTS_LIMIT)
                ->get()
                ->map(fn (Post $post): array => [
                    'title' => $post->title,
                    'excerpt' => (string) ($post->excerpt ?: str($post->body)->limit(140)),
                    'published_at' => $post->published_at?->toIso8601String(),
                    ...$this->image($post->image, $post->image_alt),
                ])
                ->all(),
            'gallery' => GalleryImage::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->limit(self::GALLERY_LIMIT)
                ->get()
                ->map(fn (GalleryImage $photo): array => [
                    'alt' => $photo->alt,
                    'category' => (string) $photo->category,
                    ...$this->image($photo->image, $photo->alt),
                ])
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(): array
    {
        $defaults = DefaultContent::settings();
        $setting = SiteSetting::query()->first();
        $acceptsTakeaway = Branch::query()->public()->where('accepts_takeaway', true)->exists();

        if (! $setting) {
            return [...$defaults, 'logo' => null, 'accepts_takeaway' => $acceptsTakeaway];
        }

        return [
            'brand' => $defaults['brand'],
            'tagline' => $setting->tagline ?: $defaults['tagline'],
            'logo' => self::imageUrl($setting->logo),
            'accepts_takeaway' => $acceptsTakeaway,
            'phone' => (string) $setting->phone,
            'whatsapp' => (string) $setting->whatsapp,
            'email' => (string) $setting->email,
            'address' => (string) $setting->address,
            'city' => (string) $setting->city,
            'map_query' => (string) $setting->map_query,
            'hours' => array_values($setting->hours ?? []),
            'socials' => array_values(array_filter($setting->socials ?? [], fn (array $social): bool => filled($social['url'] ?? null))),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sections(): array
    {
        $stored = SiteSection::query()->get()->keyBy('key');

        return collect(DefaultContent::sections())
            ->map(function (array $default, string $key) use ($stored): array {
                $section = $stored->get($key);

                if (! $section) {
                    return $this->sectionFromDefault($default);
                }

                return [
                    'eyebrow' => (string) $section->eyebrow,
                    'title' => (string) $section->title,
                    'body' => (string) $section->body,
                    ...$this->image($section->image, $section->image_alt),
                    'secondary_image' => self::imageUrl($section->secondary_image),
                    'secondary_image_alt' => (string) $section->secondary_image_alt,
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    private function sectionFromDefault(array $default): array
    {
        return [
            ...$default,
            ...$this->image($default['image'], $default['image_alt']),
            'secondary_image' => self::imageUrl($default['secondary_image'] ?? null),
            'secondary_image_alt' => $default['secondary_image_alt'] ?? '',
        ];
    }

    /**
     * Image URL plus a thumbnail srcset when a thumbnail exists.
     *
     * @return array{image: ?string, image_alt: string, srcset: ?string}
     */
    private function image(?string $path, ?string $alt): array
    {
        $srcset = null;

        if (filled($path) && ! str_starts_with($path, 'assets/')) {
            $disk = Storage::disk(ImageProcessor::DISK);
            $thumbnail = ImageProcessor::thumbnailPath($path);

            if ($disk->exists($thumbnail)) {
                $thumbnailWidth = getimagesize($disk->path($thumbnail))[0] ?? ImageProcessor::THUMBNAIL_WIDTH;
                $fullWidth = getimagesize($disk->path($path))[0] ?? ImageProcessor::MAX_WIDTH;
                $srcset = $fullWidth > $thumbnailWidth
                    ? $disk->url($thumbnail)." {$thumbnailWidth}w, ".$disk->url($path)." {$fullWidth}w"
                    : null;
            }
        }

        return [
            'image' => self::imageUrl($path),
            'image_alt' => (string) $alt,
            'srcset' => $srcset,
        ];
    }

    /**
     * Content used before the database has been migrated.
     *
     * @return array<string, mixed>
     */
    private function fromDefaults(): array
    {
        $products = array_map(fn (array $product): array => [...$product, ...$this->image($product['image'], $product['image_alt'])], DefaultContent::products());

        return [
            'settings' => [...DefaultContent::settings(), 'logo' => null],
            'sections' => array_map(fn (array $section): array => $this->sectionFromDefault($section), DefaultContent::sections()),
            'products' => $products,
            'categories' => array_values(array_unique(array_column($products, 'category'))),
            'posts' => [],
            'gallery' => [],
        ];
    }
}
