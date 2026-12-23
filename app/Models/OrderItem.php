<?php

namespace App\Models;

use App\Support\Money;
use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Copy of what was ordered, so later changes to the menu do not alter past orders.
 * The unit price already includes the extras.
 */
#[Fillable(['product_id', 'name', 'quantity', 'unit_price', 'removed_ingredients', 'extras', 'note'])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'removed_ingredients' => 'array',
            'extras' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function totalCents(): int
    {
        return Money::toCents($this->unit_price) * $this->quantity;
    }
}
