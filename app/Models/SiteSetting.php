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
#[Fillable(['tagline', 'logo', 'phone', 'whatsapp', 'email', 'address', 'city', 'map_query', 'hours', 'socials', 'accepts_takeaway', 'pickup_hours', 'closed_dates'])]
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
            'pickup_hours' => 'array',
            'closed_dates' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public function managedImageAttributes(): array
    {
        return ['logo'];
    }

    /**
     * Pick up hours by weekday, from 1 (Monday) to 7, as the settings form edits them. Until
     * they are saved for the first time they come from the configuration file.
     *
     * @return array<int, array{is_open: bool, from: ?string, until: ?string}>
     */
    public function pickupHours(): array
    {
        return $this->pickup_hours ?? array_map(
            fn (?array $hours): array => ['is_open' => $hours !== null, 'from' => $hours[0] ?? null, 'until' => $hours[1] ?? null],
            config('ordering.takeaway.hours'),
        );
    }

    /**
     * Days without pick ups.
     *
     * @return list<array{date: string, every_year: bool, reason: ?string}>
     */
    public function closedDates(): array
    {
        return array_values($this->closed_dates ?? array_map(fn (string $date): array => [
            'date' => strlen($date) === 5 ? now(config('ordering.timezone'))->year."-{$date}" : $date,
            'every_year' => strlen($date) === 5,
            'reason' => null,
        ], config('ordering.takeaway.closed_dates')));
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], ['tagline' => 'Cocina y café']);
    }
}
