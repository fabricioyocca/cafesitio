<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Support\Money;
use App\Support\PayableAccount;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Money received for some orders of a table. It is never deleted: a mistake is
 * voided, which leaves its orders unpaid again.
 */
#[Fillable(['table_session_id', 'takeaway_id', 'business_date', 'method', 'amount', 'tip', 'received_by', 'voided_at', 'voided_by', 'void_reason', 'online_checkout_id', 'external_id', 'review_note', 'cash_register_id'])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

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
}
