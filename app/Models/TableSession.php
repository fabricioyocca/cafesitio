<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToBranch;
use App\Support\PayableAccount;
use Database\Factories\TableSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * One occupation of a table, from the moment the staff opens it until they close it.
 * Its code is what lets customers order, and it is useless once the session closes.
 */
#[Fillable(['opened_by', 'code', 'is_open', 'closed_at', 'closed_by', 'unpaid_reason'])]
class TableSession extends Model implements PayableAccount
{
    /** @use HasFactory<TableSessionFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DiningTable, $this>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    /**
     * @return HasMany<TableGuest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(TableGuest::class);
    }

    /**
     * Orders that have to be paid.
     *
     * @return HasManyThrough<Order, TableGuest, $this>
     */
    public function billableOrders(): HasManyThrough
    {
        return $this->hasManyThrough(Order::class, TableGuest::class)->where('status', '!=', OrderStatus::Cancelled);
    }

    /**
     * Orders nobody paid yet.
     *
     * @return HasManyThrough<Order, TableGuest, $this>
     */
    public function unpaidOrders(): HasManyThrough
    {
        return $this->billableOrders()->whereNull('payment_id');
    }

    public function acceptsPayments(): bool
    {
        return (bool) $this->is_open;
    }

    public function accountName(): string
    {
        return $this->getRelationValue('table')->name();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<OnlineCheckout, $this>
     */
    public function onlineCheckouts(): HasMany
    {
        return $this->hasMany(OnlineCheckout::class);
    }

    /**
     * Calls nobody has attended yet.
     *
     * @return HasMany<TableCall, $this>
     */
    public function pendingCalls(): HasMany
    {
        return $this->hasMany(TableCall::class)->whereNull('attended_at')->orderBy('id');
    }

    /**
     * Orders the customers are still waiting for.
     *
     * @return HasManyThrough<Order, TableGuest, $this>
     */
    public function pendingOrders(): HasManyThrough
    {
        return $this->hasManyThrough(Order::class, TableGuest::class)->whereIn('status', OrderStatus::active());
    }

    protected function inheritedBranchId(): ?int
    {
        return $this->getRelationValue('table')?->branch_id;
    }
}
