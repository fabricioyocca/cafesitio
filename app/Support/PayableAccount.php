<?php

namespace App\Support;

use App\Models\OnlineCheckout;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Whoever owes money for some orders: an open table or a takeaway customer.
 *
 * @phpstan-require-extends Model
 */
interface PayableAccount
{
    /**
     * Orders nobody paid yet.
     *
     * @return HasMany<Order, covariant \Illuminate\Database\Eloquent\Model>|HasManyThrough<Order, covariant \Illuminate\Database\Eloquent\Model, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function unpaidOrders(): HasMany|HasManyThrough;

    /**
     * @return HasMany<Payment, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function payments(): HasMany;

    /**
     * @return HasMany<OnlineCheckout, covariant \Illuminate\Database\Eloquent\Model>
     */
    public function onlineCheckouts(): HasMany;

    /**
     * Whether the staff can still charge it or correct a payment.
     */
    public function acceptsPayments(): bool;

    /**
     * Name shown to the staff.
     */
    public function accountName(): string;
}
