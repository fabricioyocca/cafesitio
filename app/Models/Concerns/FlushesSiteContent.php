<?php

namespace App\Models\Concerns;

use App\Support\SiteContent;

/**
 * Clears the cached public site content whenever the record changes.
 */
trait FlushesSiteContent
{
    public static function bootFlushesSiteContent(): void
    {
        static::saved(fn () => SiteContent::flush());
        static::deleted(fn () => SiteContent::flush());
    }
}
