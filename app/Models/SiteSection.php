<?php

namespace App\Models;

use App\Models\Concerns\FlushesSiteContent;
use App\Models\Concerns\HasManagedImages;
use Database\Factories\SiteSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'name', 'eyebrow', 'title', 'body', 'image', 'image_alt', 'secondary_image', 'secondary_image_alt'])]
class SiteSection extends Model
{
    /** @use HasFactory<SiteSectionFactory> */
    use FlushesSiteContent, HasFactory, HasManagedImages;

    /**
     * @return list<string>
     */
    public function managedImageAttributes(): array
    {
        return ['image', 'secondary_image'];
    }
}
