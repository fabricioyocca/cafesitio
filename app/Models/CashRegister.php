<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToBranch;
use App\Support\Money;
use Database\Factories\CashRegisterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shift of the cash drawer, from the money it starts with until somebody counts it.
 */
#[Fillable(['is_open', 'opening_amount', 'opened_by', 'expected_amount', 'counted_amount', 'closed_by', 'closed_at', 'note'])]
class CashRegister extends Model
{
    /** @use HasFactory<CashRegisterFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'opening_amount' => 'decimal:2',
            'expected_amount' => 'decimal:2',
            'counted_amount' => 'decimal:2',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('is_open', true);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<CashMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /**
     * Cash received from customers, tips included, since they also end up in the drawer.
     */
    public function cashSalesCents(): int
    {
        return $this->payments()
            ->where('method', PaymentMethod::Cash)
            ->whereNull('voided_at')
            ->get()
            ->sum(fn (Payment $payment): int => $payment->totalCents());
    }

    /**
     * Money that should be in the drawer now.
     */
    public function expectedCents(): int
    {
        return Money::toCents($this->opening_amount)
            + $this->cashSalesCents()
            + $this->movements()->get()->sum(fn (CashMovement $movement): int => $movement->amountCents());
    }

    /**
     * Positive when there was money left over and negative when some was missing.
     */
    public function differenceCents(): int
    {
        return Money::toCents($this->counted_amount) - Money::toCents($this->expected_amount);
    }
}
