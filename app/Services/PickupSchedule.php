<?php

namespace App\Services;

use App\Enums\TakeawayMode;
use Illuminate\Support\Carbon;

/**
 * When a takeaway order can be picked up. Everything is in the restaurant's time zone.
 */
class PickupSchedule
{
    private const DAYS = [1 => 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábados', 'domingos'];

    /**
     * Whether something can be prepared right now.
     */
    public function isOpen(): bool
    {
        $now = $this->now();
        $hours = $this->hours($now);

        return $hours !== null && $now->gte($hours[0]) && $now->copy()->addMinutes($this->setting('preparation_minutes'))->lte($hours[1]);
    }

    /**
     * Parse what the customer chose. Null when it is not a real date and time.
     */
    public function parse(string $date, string $time): ?Carbon
    {
        return Carbon::canBeCreatedFromFormat("{$date} {$time}", 'Y-m-d H:i')
            ? Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}", config('ordering.timezone'))->startOfMinute()
            : null;
    }

    /**
     * Why the chosen time is not possible, written for the customer, or null when it is.
     */
    public function problem(Carbon $pickupAt, TakeawayMode $mode): ?string
    {
        $hours = $this->hours($pickupAt);

        // The first coffee cannot be ready before the kitchen opens.
        if ($hours !== null && $mode === TakeawayMode::Prepaid) {
            $hours[0]->addMinutes($this->setting('preparation_minutes'));
        }

        if ($hours === null || $pickupAt->lt($hours[0]) || $pickupAt->gt($hours[1])) {
            $day = self::DAYS[$pickupAt->dayOfWeekIso];

            return $hours === null ? "El {$pickupAt->format('d/m')} no abrimos. Elegí otro día." : "Los {$day} se puede retirar de {$hours[0]->format('H:i')} a {$hours[1]->format('H:i')}.";
        }

        if ($pickupAt->lt($this->earliest($mode))) {
            return $mode === TakeawayMode::OnRequest
                ? "Los encargos se piden con al menos {$this->setting('request_notice_hours')} horas de anticipación."
                : "Necesitamos al menos {$this->setting('preparation_minutes')} minutos para prepararlo.";
        }

        return $pickupAt->gt($this->latest($mode)) ? "Elegí un día hasta el {$this->latest($mode)->format('d/m')}." : null;
    }

    public function earliest(TakeawayMode $mode): Carbon
    {
        return $mode === TakeawayMode::OnRequest
            ? $this->now()->addHours($this->setting('request_notice_hours'))
            : $this->now()->addMinutes($this->setting('preparation_minutes'));
    }

    public function latest(TakeawayMode $mode): Carbon
    {
        return $this->now()->addDays($this->setting($mode === TakeawayMode::OnRequest ? 'request_days' : 'prepaid_days'))->endOfDay();
    }

    /**
     * Times offered in the form. Which ones are valid depends on the day.
     *
     * @return list<string>
     */
    public function times(): array
    {
        $hours = array_filter($this->setting('hours'));
        $time = $this->now()->setTimeFromTimeString(min(array_column($hours, 0)));
        $last = $this->now()->setTimeFromTimeString(max(array_column($hours, 1)));
        $times = [];

        while ($time->lte($last)) {
            $times[] = $time->format('H:i');
            $time->addMinutes($this->setting('slot_minutes'));
        }

        return $times;
    }

    /**
     * Moment when the kitchen has to see the order.
     */
    public function kitchenTime(?Carbon $pickupAt, TakeawayMode $mode): Carbon
    {
        if ($pickupAt === null) {
            return now();
        }

        $time = $mode === TakeawayMode::OnRequest
            ? $pickupAt->copy()->subHours($this->setting('request_notice_hours'))
            : $pickupAt->copy()->subMinutes($this->setting('kitchen_minutes_before'));

        return $time->max(now());
    }

    /**
     * @return array{Carbon, Carbon}|null Null when the restaurant does not open that day.
     */
    private function hours(Carbon $day): ?array
    {
        $isClosed = array_intersect([$day->format('m-d'), $day->toDateString()], $this->setting('closed_dates')) !== [];
        $hours = $isClosed ? null : $this->setting('hours')[$day->dayOfWeekIso] ?? null;

        return $hours ? [$day->copy()->setTimeFromTimeString($hours[0]), $day->copy()->setTimeFromTimeString($hours[1])] : null;
    }

    private function now(): Carbon
    {
        return now(config('ordering.timezone'));
    }

    private function setting(string $key): mixed
    {
        return config("ordering.takeaway.{$key}");
    }
}
