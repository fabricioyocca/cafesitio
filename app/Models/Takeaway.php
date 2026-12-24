<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToBranch;
use App\Support\PayableAccount;
use Database\Factories\TakeawayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Purchase to take away. It starts as a cart and, once placed, has up to two orders:
 * what is paid beforehand and what is made on request. Only who knows the token sees it.
 */
#[Fillable(['token', 'name', 'phone', 'cart', 'placed_at'])]
#[Hidden(['token'])]
class Takeaway extends Model implements PayableAccount
{
    /** @use HasFactory<TakeawayFactory> */
    use BelongsToBranch, HasFactory, Prunable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cart' => 'array',
            'placed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function unpaidOrders(): HasMany
    {
        return $this->orders()->where('status', '!=', OrderStatus::Cancelled)->whereNull('payment_id');
    }

    /**
     * Orders the restaurant accepted and has to charge when they are picked up.
     *
     * @return HasMany<Order, $this>
     */
    public function ordersToCharge(): HasMany
    {
        return $this->unpaidOrders()->whereNotIn('status', [OrderStatus::AwaitingPayment, OrderStatus::Requested]);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function onlineCheckouts(): HasMany
    {
        return $this->hasMany(OnlineCheckout::class);
    }

    public function acceptsPayments(): bool
    {
        return $this->orders->contains(fn (Order $order): bool => $order->status !== OrderStatus::Cancelled
            && ($order->status !== OrderStatus::Delivered || ! $order->isPaid()));
    }

    public function accountName(): string
    {
        return "Para llevar · {$this->name}";
    }

    public function url(): string
    {
        return route('takeaway.show', ['takeaway' => $this->token]);
    }

    /**
     * Link to write to the customer. Local numbers get the Argentine mobile prefix.
     */
    public function whatsappUrl(string $message): string
    {
        $digits = ltrim((string) preg_replace('/\D/', '', (string) $this->phone), '0');

        return 'https://wa.me/'.(str_starts_with($digits, '54') ? $digits : "549{$digits}").'?text='.rawurlencode($message);
    }

    /**
     * Carts that were never placed.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->whereNull('placed_at')->where('updated_at', '<', now()->subDays(2));
    }
}
