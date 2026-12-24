<?php

namespace App\Filament\Orders\Concerns;

use App\Enums\ProductOptionType;
use App\Exceptions\OrderCannotBePlacedException;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\ProductOption;
use App\Services\OrderPlacer;
use App\Services\TableCart;
use App\Support\CartLine;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Lets the staff order for whoever prefers to ask instead of using their phone.
 */
trait TakesOrders
{
    private const NEW_GUEST = 'new';

    /** @var Collection<int, Product>|null */
    private ?Collection $orderableProducts = null;

    public function takeOrderAction(): Action
    {
        return Action::make('takeOrder')
            ->label('Cargar pedido')
            ->icon(Heroicon::OutlinedPlus)
            ->color('gray')
            ->authorize(function (array $arguments): bool {
                $session = $this->openSession($arguments);

                return $session !== null && Gate::allows('takeOrder', $session);
            })
            ->modalHeading(fn (array $arguments): string => 'Cargar un pedido de la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalWidth(Width::TwoExtraLarge)
            ->schema(fn (array $arguments): array => [
                Select::make('guest')
                    ->label('¿A qué cuenta va?')
                    ->options([
                        self::NEW_GUEST => 'Una cuenta nueva',
                        ...($this->openSession($arguments)?->guests()->orderBy('id')->pluck('name', 'id')
                            ->mapWithKeys(fn (string $name, int $id): array => ["guest-{$id}" => $name])->all() ?? []),
                    ])
                    ->default(self::NEW_GUEST)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                TextInput::make('name')
                    ->label('Nombre de la cuenta')
                    ->default('Mesa')
                    ->maxLength(40)
                    ->required()
                    ->visible(fn (Get $get): bool => $get('guest') === self::NEW_GUEST),
                Repeater::make('items')
                    ->label('Productos')
                    ->schema($this->itemFields())
                    ->columns(3)
                    ->minItems(1)
                    ->maxItems(config('ordering.max_cart_lines'))
                    ->defaultItems(1)
                    ->reorderable(false)
                    ->addActionLabel('Agregar otro producto'),
                Text::make(fn (Get $get): string => 'Total: '.Money::format(
                    app(TableCart::class)->resolve($this->cartEntries($get('items') ?? []))->sum(fn (CartLine $line): int => $line->totalCents())
                ))->size(TextSize::Large)->weight(FontWeight::Bold)->color('primary'),
            ])
            ->modalSubmitActionLabel('Enviar a la cocina')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, OrderPlacer $orders, Action $action): void {
                $session = $this->openSession($arguments);

                if (! $session) {
                    return;
                }

                try {
                    $order = $orders->placeByStaff(
                        $session,
                        $data['guest'] === self::NEW_GUEST ? null : (int) Str::after($data['guest'], 'guest-'),
                        $data['name'] ?? '',
                        $this->cartEntries($data['items']),
                        auth()->user(),
                    );
                } catch (OrderCannotBePlacedException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title("Pedido {$order->displayNumber()} enviado a la cocina.")->send();
            });
    }

    /**
     * @return list<Select|TextInput|CheckboxList>
     */
    private function itemFields(): array
    {
        return [
            Select::make('product_id')
                ->label('Producto')
                ->options(fn (): array => $this->orderableProducts()
                    ->groupBy(fn (Product $product): string => $product->category?->name ?? 'Carta')
                    ->map(fn (Collection $products): array => $products
                        ->mapWithKeys(fn (Product $product): array => [$product->id => "{$product->name} — ".Money::format(Money::toCents($product->price))])
                        ->all())
                    ->all())
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated(fn (Set $set): mixed => $set('option_ids', []))
                ->columnSpan(2),
            TextInput::make('quantity')->label('Cantidad')->integer()->minValue(1)->maxValue(config('ordering.max_quantity'))->default(1)->required()->live(debounce: 400),
            CheckboxList::make('option_ids')
                ->label('Cambios')
                ->options(fn (Get $get): array => $this->orderableProducts()->find($get('product_id'))?->options
                    ->mapWithKeys(fn (ProductOption $option): array => [$option->id => $option->type === ProductOptionType::Removable
                        ? "Sin {$option->name}"
                        : "{$option->name} (+ ".Money::format(Money::toCents($option->price)).')'])
                    ->all() ?? [])
                ->visible(fn (Get $get): bool => (bool) $this->orderableProducts()->find($get('product_id'))?->options->isNotEmpty())
                ->columns(2)
                ->live()
                ->columnSpanFull(),
            TextInput::make('note')->label('Aclaración (opcional)')->maxLength(140)->columnSpanFull(),
        ];
    }

    /**
     * Rows of the form as cart entries, skipping the ones without a product yet.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     * @return list<array{key: string, product_id: int, quantity: int, option_ids: list<int>, note: ?string}>
     */
    private function cartEntries(array $items): array
    {
        return collect($items)
            ->filter(fn (array $item): bool => filled($item['product_id'] ?? null))
            ->map(fn (array $item): array => [
                'key' => Str::random(12),
                'product_id' => (int) $item['product_id'],
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'option_ids' => array_values(array_unique(array_map(intval(...), $item['option_ids'] ?? []))),
                'note' => ($item['note'] ?? null) ?: null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Product>
     */
    private function orderableProducts(): Collection
    {
        return $this->orderableProducts ??= Product::query()
            ->active()
            ->with(['category', 'options'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->reject(fn (Product $product): bool => $product->isSoldOut())
            ->values();
    }
}
