<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['table_guest_id', 'business_date', 'number', 'status', 'total', 'status_changed_at', 'status_changed_by', 'payment_id'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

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
     * Number shown to customers and staff. It starts again every day.
     */
    public function displayNumber(): string
    {
        return '#'.str_pad((string) $this->number, 3, '0', STR_PAD_LEFT);
    }
}
