<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Support\CurrentBranch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data of one branch. While there is a current branch, every query only finds what
 * belongs to it, and new records are created in it.
 */
trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query): void {
            $current = app(CurrentBranch::class);

            if ($current->isMissing()) {
                $query->whereRaw('0 = 1');
            } elseif ($current->id() !== null) {
                $query->where($query->qualifyColumn('branch_id'), $current->id());
            }
        });

        static::creating(function (self $record): void {
            $record->branch_id ??= $record->inheritedBranchId() ?? app(CurrentBranch::class)->id();
        });
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Branch of what this record hangs from, such as the table of a session.
     */
    protected function inheritedBranchId(): ?int
    {
        return null;
    }
}
