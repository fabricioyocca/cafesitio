<?php

namespace App\Filament\Orders\Concerns;

use App\Enums\PaymentMethod;
use App\Models\CashRegister;
use App\Support\Money;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;

/**
 * Fields of the form the cashier fills in to charge an account.
 */
trait ChargesAccounts
{
    private const SPLIT = 'split';

    /**
     * @param  Closure(Get): int  $consumptionCents  What is being charged, without the tip.
     * @return list<Component>
     */
    protected function paymentFields(Closure $consumptionCents): array
    {
        $total = fn (Get $get): int => $consumptionCents($get) + $this->pesosToCents($get('tip'));
        $isSplit = fn (Get $get): bool => $get('method') === self::SPLIT;
        $cashDue = fn (Get $get): int => match ($get('method')) {
            PaymentMethod::Cash->value => $total($get),
            self::SPLIT => $this->pesosToCents($get('split_'.PaymentMethod::Cash->value)),
            default => 0,
        };

        return [
            $this->pesosField('tip', 'Propina (opcional)')->helperText('En pesos, sin puntos ni centavos.'),
            Text::make(fn (Get $get): string => 'Total a cobrar: '.Money::format($total($get)))
                ->size(TextSize::Large)->weight(FontWeight::Bold)->color('primary'),
            ToggleButtons::make('method')
                ->label('Medio de pago')
                ->options([...PaymentMethod::atTheCounter(), self::SPLIT => 'Varios medios'])
                ->inline()
                ->required()
                ->live()
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $total): void {
                    if ($value === self::SPLIT && array_sum($this->splitParts($get, $total($get))) !== $total($get)) {
                        $fail('Lo repartido no coincide con el total a cobrar.');
                    }
                }),
            Grid::make(3)
                ->visible($isSplit)
                ->schema(array_map(
                    fn (string $method, string $label): TextInput => $this->pesosField("split_{$method}", $label),
                    array_keys(PaymentMethod::atTheCounter()),
                    PaymentMethod::atTheCounter(),
                )),
            Text::make(fn (Get $get): string => $this->describeSplit($total($get) - array_sum($this->splitParts($get, $total($get)))))
                ->visible($isSplit)
                ->weight(FontWeight::Bold),
            Text::make('La caja está cerrada. Abrila en la sección Caja para poder cobrar en efectivo.')
                ->color('danger')
                ->visible(fn (Get $get): bool => $cashDue($get) > 0 && CashRegister::query()->open()->doesntExist()),
            $this->pesosField('cash_received', '¿Con cuánto paga en efectivo? (opcional)')
                ->helperText('Para calcular el vuelto. Dejalo vacío si paga justo.')
                ->visible(fn (Get $get): bool => $cashDue($get) > 0)
                ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $cashDue): void {
                    if ($this->pesosToCents($value) < $cashDue($get)) {
                        $fail('No alcanza para lo que se paga en efectivo.');
                    }
                }),
            Text::make(fn (Get $get): string => 'Vuelto: '.Money::format($this->pesosToCents($get('cash_received')) - $cashDue($get)))
                ->size(TextSize::Large)
                ->weight(FontWeight::Bold)
                ->visible(fn (Get $get): bool => $cashDue($get) > 0 && $this->pesosToCents($get('cash_received')) >= $cashDue($get)),
        ];
    }

    /**
     * How the total is paid, as the recorder expects it.
     *
     * @param  array<string, mixed>  $data
     * @return PaymentMethod|array<string, int>
     */
    protected function payWith(array $data, int $totalCents): PaymentMethod|array
    {
        return $data['method'] === self::SPLIT
            ? $this->splitParts(fn (string $field): mixed => $data[$field] ?? null, $totalCents)
            : PaymentMethod::from($data['method']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function cashReceivedCents(array $data): ?int
    {
        return filled($data['cash_received'] ?? null) ? $this->pesosToCents($data['cash_received']) : null;
    }

    protected function pesosToCents(mixed $pesos): int
    {
        return is_numeric($pesos) ? max(0, Money::toCents($pesos)) : 0;
    }

    /**
     * Amounts are typed in whole pesos, so the cents of the total go to the last method used.
     *
     * @param  callable(string): mixed  $get
     * @return array<string, int>
     */
    private function splitParts(callable $get, int $totalCents): array
    {
        $parts = array_filter(array_map(
            fn (string $method): int => $this->pesosToCents($get("split_{$method}")),
            array_combine(array_keys(PaymentMethod::atTheCounter()), array_keys(PaymentMethod::atTheCounter())),
        ));
        $missing = $totalCents - array_sum($parts);

        if ($parts !== [] && $missing > 0 && $missing < 100) {
            $parts[array_key_last($parts)] += $missing;
        }

        return $parts;
    }

    private function describeSplit(int $missingCents): string
    {
        return match (true) {
            $missingCents > 0 => 'Falta repartir '.Money::format($missingCents),
            $missingCents < 0 => 'Te pasaste por '.Money::format(-$missingCents),
            default => 'Está todo repartido.',
        };
    }

    private function pesosField(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('$')
            ->integer()
            ->minValue(0)
            ->maxValue(99_999_999)
            ->live(debounce: 400);
    }
}
