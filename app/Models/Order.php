<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\TakeawayMode;
use App\Models\Concerns\BelongsToBranch;
use App\Support\CartLine;
use App\Support\Money;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

#[Fillable(['table_guest_id', 'business_date', 'number', 'status', 'total', 'status_changed_at', 'status_changed_by', 'payment_id', 'takeaway_id', 'takeaway_mode', 'pickup_at', 'kitchen_at', 'cancel_reason', 'taken_by'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use BelongsToBranch, HasFactory;

    /** @var array<string, string> */
    protected $attributes = [
        'status' => 'new',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'number' => 'integer',
            'status' => OrderStatus::class,
            'total' => 'decimal:2',
            'status_changed_at' => 'datetime',
            'takeaway_mode' => TakeawayMode::class,
            'pickup_at' => 'datetime',
            'kitchen_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<TableGuest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(TableGuest::class, 'table_guest_id');
    }

    /**
     * Member of the staff who entered it. Null when the customer ordered from their phone.
     *
     * @return BelongsTo<User, $this>
     */
    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    /**
     * @return BelongsTo<Takeaway, $this>
     */
    public function takeaway(): BelongsTo
    {
        return $this->belongsTo(Takeaway::class);
    }

    /**
     * Active orders the kitchen has to see now. The ones for later appear when their time comes.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onBoard(Builder $query): void
    {
        $query->whereIn('status', OrderStatus::active())
            ->where(fn (Builder $query): Builder => $query->whereNull('kitchen_at')->orWhere('kitchen_at', '<=', now()));
    }

    /**
     * Copy the cart lines, so later changes to the menu do not alter the order.
     *
     * @param  Collection<int, CartLine>  $lines
     */
    public function addLines(Collection $lines): void
    {
        $this->items()->createMany($lines->map(fn (CartLine $line): array => [
            'product_id' => $line->product->id,
            'name' => $line->product->name,
            'quantity' => $line->quantity,
            'unit_price' => Money::fromCents($line->unitCents()),
            'removed_ingredients' => $line->removedIngredients(),
            'extras' => $line->extras(),
            'note' => $line->note,
        ]));
    }

    /**
     * When it has to be ready. Tables and "as soon as possible" count from the start.
     */
    public function dueAt(): Carbon
    {
        return $this->pickup_at ?? $this->kitchenStart()->copy()->addMinutes(config('ordering.late_after_minutes'));
    }

    public function isLate(): bool
    {
        return $this->dueAt()->lte(now());
    }

    /**
     * At the tables people pay at the end; to take away, before leaving.
     */
    public function canBeHandedOver(): bool
    {
        return $this->takeaway_id === null || $this->isPaid();
    }

    /**
     * Pick up time as people say it.
     */
    public function pickupLabel(): string
    {
        if (! $this->pickup_at) {
            return 'Lo antes posible';
        }

        $pickupAt = $this->pickup_at->copy()->timezone(config('ordering.timezone'))->locale('es');

        return match (true) {
            $pickupAt->isToday() => 'Hoy a las '.$pickupAt->format('H:i'),
            $pickupAt->isTomorrow() => 'Mañana a las '.$pickupAt->format('H:i'),
            default => ucfirst($pickupAt->isoFormat('dddd D/M')).' a las '.$pickupAt->format('H:i'),
        };
    }

    /**
     * When the kitchen started to be responsible for it.
     */
    public function kitchenStart(): Carbon
    {
        return $this->kitchen_at ?? $this->created_at;
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function isPaid(): bool
    {
        return $this->payment_id !== null;
    }

    /**
     * Number shown to customers and staff. At the tables it starts again every day.
     */
    public function displayNumber(): string
    {
        return $this->number === null ? "L-{$this->id}" : '#'.str_pad((string) $this->number, 3, '0', STR_PAD_LEFT);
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
        return $this->takeaway?->branch_id ?? $this->guest?->session?->branch_id;
    }
}
