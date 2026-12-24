<?php

namespace App\Services;

use App\Models\Product;
use App\Models\TableGuest;
use App\Models\Takeaway;
use App\Support\CartLine;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * What a customer has chosen but not sent yet, at a table or to take away. Only identifiers are stored:
 * names and prices always come from the current menu.
 */
class TableCart
{
    /**
     * Lines that can still be ordered. A line is left out when its product or any
     * of its options is gone, so nobody receives an ingredient they asked to remove.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(TableGuest|Takeaway $customer): Collection
    {
        return $this->resolve($customer->cart ?? [], $customer instanceof Takeaway);
    }

    /**
     * Load products and prices for what was chosen, leaving out what cannot be ordered.
     *
     * @param  array<int, array{key: string, product_id: int, quantity: int, option_ids: list<int>, note: ?string}>  $entries
     * @return Collection<int, CartLine>
     */
    public function resolve(array $entries, bool $isTakeaway = false): Collection
    {
        $entries = collect($entries);

        $products = Product::query()
            ->active()
            ->with('options')
            ->findMany($entries->pluck('product_id')->unique())
            ->keyBy('id');

        return $entries
            ->map(function (array $entry) use ($products, $isTakeaway): ?CartLine {
                $product = $products->get($entry['product_id']);
                $options = $product?->options->whereIn('id', $entry['option_ids'])->values();

                if (! $product?->canBeOrdered($isTakeaway) || $options->count() !== count($entry['option_ids'])) {
                    return null;
                }

                return new CartLine($entry['key'], $product, $options, $entry['quantity'], $entry['note']);
            })
            ->filter()
            ->values();
    }

    /**
     * Drop the lines that can no longer be ordered and tell whether there were any.
     */
    public function prune(TableGuest|Takeaway $customer): bool
    {
        $validKeys = $this->lines($customer)->pluck('key');

        if ($validKeys->count() === count($customer->cart ?? [])) {
            return false;
        }

        $this->change($customer, fn (Collection $entries): Collection => $entries->whereIn('key', $validKeys));

        return true;
    }

    /**
     * @param  list<int>  $optionIds
     *
     * @throws ValidationException
     */
    public function add(TableGuest|Takeaway $customer, Product $product, int $quantity, array $optionIds, ?string $note): void
    {
        if (! $product->canBeOrdered($customer instanceof Takeaway)) {
            throw ValidationException::withMessages(['quantity' => "{$product->name} se agotó por hoy."]);
        }

        $this->change($customer, function (Collection $entries) use ($product, $quantity, $optionIds, $note): Collection {
            if ($entries->count() >= config('ordering.max_cart_lines')) {
                throw ValidationException::withMessages([
                    'quantity' => 'Tu pedido ya tiene muchos productos. Envialo y después seguí con otro.',
                ]);
            }

            return $entries->push([
                'key' => Str::random(12),
                'product_id' => $product->id,
                'quantity' => $quantity,
                'option_ids' => $optionIds,
                'note' => $note,
            ]);
        });
    }

    public function updateQuantity(TableGuest|Takeaway $customer, string $key, int $quantity): void
    {
        $this->change($customer, fn (Collection $entries): Collection => $entries->map(
            fn (array $entry): array => $entry['key'] === $key ? [...$entry, 'quantity' => $quantity] : $entry,
        ));
    }

    public function remove(TableGuest|Takeaway $customer, string $key): void
    {
        $this->change($customer, fn (Collection $entries): Collection => $entries->where('key', '!=', $key));
    }

    /**
     * Apply a change to the latest stored cart, so two quick taps do not overwrite each other.
     *
     * @param  Closure(Collection<int, array<string, mixed>>): Collection<int, array<string, mixed>>  $change
     */
    private function change(TableGuest|Takeaway $customer, Closure $change): void
    {
        DB::transaction(function () use ($customer, $change): void {
            $current = $customer->newQuery()->lockForUpdate()->findOrFail($customer->id);
            $customer->update(['cart' => $change(collect($current->cart ?? []))->values()->all()]);
        });
    }
}
