<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\TableGuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One person ordering from a table, with a private tab. Only the phone that holds
 * the secret token can see it; the database keeps just its hash.
 */
#[Fillable(['name', 'token_hash', 'cart'])]
#[Hidden(['token_hash'])]
class TableGuest extends Model
{
    /** @use HasFactory<TableGuestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cart' => 'array',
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
     * Orders that have to be paid.
     *
     * @return HasMany<Order, $this>
     */
    public function billableOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where('status', '!=', OrderStatus::Cancelled);
    }

    /**
     * Orders nobody paid yet.
     *
     * @return HasMany<Order, $this>
     */
    public function unpaidOrders(): HasMany
    {
        return $this->billableOrders()->whereNull('payment_id');
    }

    /**
     * @return HasMany<OnlineCheckout, $this>
     */
    public function onlineCheckouts(): HasMany
    {
        return $this->hasMany(OnlineCheckout::class);
    }
}
