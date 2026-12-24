<?php

namespace App\Models;

use App\Enums\StaffRole;
use Carbon\CarbonImmutable;
use Database\Factories\BranchAssignmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Where somebody works, with which role and when: always, some days of the week, or
 * between two dates. Access ends by itself when the dates pass.
 */
#[Fillable(['branch_id', 'user_id', 'role', 'weekdays', 'starts_on', 'ends_on'])]
class BranchAssignment extends Model
{
    /** @use HasFactory<BranchAssignmentFactory> */
    use HasFactory;

    public const WEEKDAYS = [1 => 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => StaffRole::class,
            'weekdays' => 'array',
            'starts_on' => 'date:Y-m-d',
            'ends_on' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Working day in the restaurant. It ends some hours after midnight, so nobody loses
     * access in the middle of a late shift.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('ordering.timezone'))->subHours(config('ordering.staff_day_ends_at'))->startOfDay();
    }

    public function isValidOn(CarbonImmutable $day): bool
    {
        $date = $day->toDateString();

        return ($this->starts_on === null || $this->starts_on->toDateString() <= $date)
            && ($this->ends_on === null || $this->ends_on->toDateString() >= $date)
            && (blank($this->weekdays) || in_array($day->dayOfWeekIso, array_map(intval(...), $this->weekdays), true));
    }

    public function hasEnded(): bool
    {
        return $this->ends_on !== null && $this->ends_on->toDateString() < self::today()->toDateString();
    }

    /**
     * When two apply on the same day the more specific one wins: covering a shift as
     * cashier on Friday counts more than being a waiter every day.
     *
     * @return array{bool, bool, int}
     */
    public function precedence(): array
    {
        return [$this->starts_on !== null || $this->ends_on !== null, filled($this->weekdays), $this->id];
    }

    /**
     * When it applies, as people say it.
     */
    public function schedule(): string
    {
        $days = filled($this->weekdays)
            ? collect(self::WEEKDAYS)->only(array_map(intval(...), $this->weekdays))->join(', ')
            : null;
        [$from, $until] = [$this->starts_on?->format('d/m/Y'), $this->ends_on?->format('d/m/Y')];

        $dates = match (true) {
            $from !== null && $from === $until => "Solo el {$from}",
            $from !== null && $until !== null => "Del {$from} al {$until}",
            $from !== null => "Desde el {$from}",
            $until !== null => "Hasta el {$until}",
            default => null,
        };

        return implode(' · ', array_filter([$days, $dates])) ?: 'Siempre';
    }
}
