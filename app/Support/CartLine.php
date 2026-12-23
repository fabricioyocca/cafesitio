<?php

namespace App\Support;

use App\Enums\ProductOptionType;
use App\Models\Product;
use App\Models\ProductOption;
use Illuminate\Support\Collection;

/**
 * A cart entry with its product and options loaded and priced from the database.
 */
final readonly class CartLine
{
    /**
     * @param  Collection<int, ProductOption>  $options
     */
    public function __construct(
        public string $key,
        public Product $product,
        public Collection $options,
        public int $quantity,
        public ?string $note,
    ) {}

    public function unitCents(): int
    {
        return Money::toCents($this->product->price)
            + $this->options->where('type', ProductOptionType::Extra)->sum(fn (ProductOption $option): int => Money::toCents($option->price));
    }

    public function totalCents(): int
    {
        return $this->unitCents() * $this->quantity;
    }

    /**
     * @return list<string>
     */
    public function removedIngredients(): array
    {
        return $this->options->where('type', ProductOptionType::Removable)->pluck('name')->values()->all();
    }

    /**
     * @return list<array{name: string, price: string}>
     */
    public function extras(): array
    {
        return $this->options
            ->where('type', ProductOptionType::Extra)
            ->map(fn (ProductOption $option): array => ['name' => $option->name, 'price' => $option->price])
            ->values()
            ->all();
    }
}
