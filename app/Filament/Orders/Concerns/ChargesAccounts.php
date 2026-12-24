<?php

namespace App\Filament\Orders\Concerns;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Support\Money;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;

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

    /**
     * Without an open register the cash is not counted, which is only noticed at the end of the day.
     */
    protected function warnAboutClosedRegister(Payment $payment): void
    {
        if ($payment->method === PaymentMethod::Cash && $payment->cash_register_id === null) {
            Notification::make()
                ->warning()
                ->title('La caja está cerrada')
                ->body('El cobro quedó registrado, pero este efectivo no se suma a ninguna caja. Abrila en la sección Caja.')
                ->persistent()
                ->send();
        }
    }

    protected function tipCents(mixed $tip): int
    {
        return is_numeric($tip) ? max(0, Money::toCents($tip)) : 0;
    }
}
