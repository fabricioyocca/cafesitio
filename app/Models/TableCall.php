<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\TableCallType;
use App\Models\Concerns\BelongsToBranch;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A customer asking for somebody to come to the table.
 */
#[Fillable(['table_session_id', 'table_guest_id', 'type', 'payment_method', 'cash_amount', 'attended_at', 'attended_by'])]
class TableCall extends Model
{
    use BelongsToBranch;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TableCallType::class,
            'payment_method' => PaymentMethod::class,
            'cash_amount' => 'decimal:2',
            'attended_at' => 'datetime',
        ];
    }

    /**
     * What the staff reads after the name of the table, with how the customer wants to pay.
     */
    public function description(): string
    {
        return implode(' · ', array_filter([
            $this->type->label(),
            $this->payment_method?->getLabel(),
            $this->cash_amount === null ? null : 'paga con '.Money::format(Money::toCents($this->cash_amount)),
        ]));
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

    protected function inheritedBranchId(): ?int
    {
        return $this->session?->branch_id;
    }
}
