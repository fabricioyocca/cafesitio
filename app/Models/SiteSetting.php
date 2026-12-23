<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteContent;
use App\Models\Concerns\HasManagedImages;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Single-row table with the site's general settings.
 */
#[Fillable(['tagline', 'logo', 'phone', 'whatsapp', 'email', 'address', 'city', 'map_query', 'hours', 'socials', 'accepts_takeaway'])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use FlushesSiteContent, HasFactory, HasManagedImages;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours' => 'array',
            'socials' => 'array',
            'accepts_takeaway' => 'boolean',
        ];
    }

    /**
     * @return list<string>
     */
    public function managedImageAttributes(): array
    {
        return ['logo'];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['tagline' => 'Cocina y café']);
    }
}
