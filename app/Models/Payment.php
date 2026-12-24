<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToBranch;
use App\Support\CurrentBranch;
use App\Support\Money;
use App\Support\PayableAccount;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Money received for some orders of an account. It is never deleted: a mistake is
 * voided, which leaves its orders unpaid again. When it is split between several methods
 * there is one record for each, and the orders belong to the first one.
 */
#[Fillable(['table_session_id', 'takeaway_id', 'business_date', 'method', 'amount', 'tip', 'received_by', 'voided_at', 'voided_by', 'void_reason', 'online_checkout_id', 'external_id', 'review_note', 'cash_register_id', 'split_of', 'cash_received'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToBranch, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'tip' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'voided_at' => 'datetime',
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
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * First record of a payment split between several methods.
     *
     * @return BelongsTo<self, $this>
     */
    public function splitOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'split_of');
    }

    /**
     * The other records of a split payment.
     *
     * @return HasMany<self, $this>
     */
    public function otherParts(): HasMany
    {
        return $this->hasMany(self::class, 'split_of')->orderBy('id');
    }

    /**
     * Printable ticket, in the panel of its branch.
     */
    public function ticketUrl(): string
    {
        return route('filament.pedidos.payments.ticket', [
            'tenant' => app(CurrentBranch::class)->get()->slug ?? $this->branch->slug,
            'payment' => $this->id,
        ]);
    }

    public function main(): self
    {
        return $this->splitOf ?? $this;
    }

    /**
     * Every record of the payment: only this one unless it was split.
     *
     * @return Collection<int, self>
     */
    public function parts(): Collection
    {
        return $this->main()->otherParts->toBase()->prepend($this->main());
    }

    /**
     * What was given back when the customer paid in cash with more than the exact amount.
     */
    public function changeCents(): int
    {
        return $this->cash_received === null ? 0 : Money::toCents($this->cash_received) - $this->totalCents();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    /**
     * Register that was open when it was charged at the counter.
     *
     * @return BelongsTo<CashRegister, $this>
     */
    public function cashRegister(): BelongsTo
    {
        return $this->belongsTo(CashRegister::class);
    }

    /**
     * Whether it was paid from the customer's phone.
     */
    public function isOnline(): bool
    {
        return $this->external_id !== null;
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function ticketNumber(): string
    {
        return 'N.º '.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function tipCents(): int
    {
        return Money::toCents($this->tip);
    }

    /**
     * Everything the customer handed over, tip included.
     */
    public function totalCents(): int
    {
        return Money::toCents($this->amount) + $this->tipCents();
    }

    /**
     * Written as a range so the database can use the index.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onDate(Builder $query, string $date): void
    {
        $query->where('business_date', '>=', $date)->where('business_date', '<', Carbon::parse($date)->addDay()->toDateString());
    }

    protected function inheritedBranchId(): ?int
    {
        return $this->takeaway?->branch_id ?? $this->session?->branch_id;
    }
}
