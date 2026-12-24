<?php

namespace App\Models;

use App\Enums\TableCallType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer asking for somebody to come to the table.
 */
#[Fillable(['table_session_id', 'table_guest_id', 'type', 'attended_at', 'attended_by'])]
class TableCall extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TableCallType::class,
            'attended_at' => 'datetime',
        ];
    }

    /**
     * Calls from open tables that nobody attended yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('attended_at')->whereRelation('session', 'is_open', true);
    }

    /**
     * @return BelongsTo<TableSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    /**
     * @return BelongsTo<TableGuest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(TableGuest::class, 'table_guest_id');
    }
}
