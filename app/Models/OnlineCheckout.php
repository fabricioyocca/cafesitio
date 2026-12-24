<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBranch;
use App\Support\Money;
use App\Support\PayableAccount;
use Database\Factories\OnlineCheckoutFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An attempt to pay with Mercado Pago. It remembers which orders and how much the
 * customer agreed to pay. It is not money: that only exists once there is a Payment.
 */
#[Fillable(['reference', 'table_session_id', 'takeaway_id', 'table_guest_id', 'order_ids', 'amount', 'tip', 'preference_id', 'payment_url', 'expires_at'])]
class OnlineCheckout extends Model
{
    /** @use HasFactory<OnlineCheckoutFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_ids' => 'array',
            'amount' => 'decimal:2',
            'tip' => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TableSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(TableSession::class, 'table_session_id');
    }

    /**
     * @return BelongsTo<Takeaway, $this>
     */
    public function takeaway(): BelongsTo
    {
        return $this->belongsTo(Takeaway::class);
    }

    public function account(): PayableAccount
    {
        return $this->takeaway ?? $this->session;
    }

    /**
     * @return BelongsTo<TableGuest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(TableGuest::class, 'table_guest_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Attempts that can still be paid.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('expires_at', '>', now())->whereDoesntHave('payments');
    }

    /**
     * Attempts that may have been paid without us knowing yet, even if they just expired.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingConfirmation(Builder $query): void
    {
        $query->where('created_at', '>=', now()->subHour())->whereDoesntHave('payments');
    }

    public function totalCents(): int
    {
        return Money::toCents($this->amount) + Money::toCents($this->tip);
    }

    /**
     * @param  list<int>  $orderIds
     */
    public function includesAnyOf(array $orderIds): bool
    {
        return array_intersect($this->order_ids, $orderIds) !== [];
    }

    protected function inheritedBranchId(): ?int
    {
        return $this->takeaway?->branch_id ?? $this->session?->branch_id;
    }
}
