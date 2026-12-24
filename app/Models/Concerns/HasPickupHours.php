<?php

namespace App\Models\Concerns;

/**
 * When takeaway orders can be picked up. Until it is saved for the first time it comes
 * from the configuration file.
 */
trait HasPickupHours
{
    /**
     * Pick up hours by weekday, from 1 (Monday) to 7, as the settings form edits them.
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
}
