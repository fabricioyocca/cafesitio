<?php

namespace App\Filament\Orders\Concerns;

use App\Enums\PaymentMethod;
use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;

/**
 * Fields of the form the cashier fills in to charge an account.
 */
trait ChargesAccounts
{
    /**
     * @return array{ToggleButtons, TextInput}
     */
    protected function paymentFields(): array
    {
        return [
            ToggleButtons::make('method')->label('Medio de pago')->options(PaymentMethod::atTheCounter())->inline()->required(),
            TextInput::make('tip')
                ->label('Propina (opcional)')
                ->helperText('En pesos, sin puntos ni centavos.')
                ->prefix('$')
                ->integer()
                ->minValue(0)
                ->maxValue(9_999_999)
                ->live(debounce: 400),
        ];
    }

    protected function tipCents(mixed $tip): int
    {
        return is_numeric($tip) ? max(0, Money::toCents($tip)) : 0;
    }
}
