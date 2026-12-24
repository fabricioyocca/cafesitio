<?php

namespace App\Filament\Orders\Pages;

use App\Models\Product;
use App\Models\ProductCategory;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Where the staff says what ran out. Everything is for sale again the next day.
 */
class AvailabilityBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNoSymbol;

    protected static ?string $navigationLabel = 'Agotados';

    protected static ?string $title = 'Agotado por hoy';

    protected static ?string $slug = 'agotados';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.orders.availability';

    public function setSoldOut(int $productId, bool $isSoldOut): void
    {
        Product::query()->active()->findOrFail($productId)->update(['sold_out_on' => $isSoldOut ? Product::today() : null]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'categories' => ProductCategory::query()
                ->with(['products' => fn ($query) => $query->active()->orderBy('sort_order')->orderBy('id')])
                ->orderBy('sort_order')
                ->get()
                ->filter(fn (ProductCategory $category): bool => $category->products->isNotEmpty()),
        ];
    }
}
