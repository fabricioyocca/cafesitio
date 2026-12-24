<?php

namespace App\Filament\Orders\Pages;

use App\Exceptions\CashRegisterException;
use App\Models\CashRegister;
use App\Models\Payment;
use App\Services\CashDesk;
use App\Support\Money;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Cash drawer: how much it starts with, what goes in and out, and the count at the end.
 */
class CashRegisterBoard extends Page
{
    private const CLOSINGS_SHOWN = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'Caja';

    protected static ?string $title = 'Caja';

    protected static ?string $slug = 'caja';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.orders.cash-register';

    public static function canAccess(): bool
    {
        return Gate::allows('manage', CashRegister::class);
    }

    public function openRegisterAction(): Action
    {
        return Action::make('openRegister')
            ->label('Abrir caja')
            ->icon(Heroicon::OutlinedLockOpen)
            ->schema([$this->amountField('amount', '¿Con cuánto efectivo empieza?')->default(0)])
            ->modalSubmitActionLabel('Abrir caja')
            ->modalCancelActionLabel('Volver')
            ->action(fn (array $data, CashDesk $desk) => $this->attempt(
                fn () => $desk->open(Money::toCents($data['amount']), auth()->user()),
                'Caja abierta.',
            ));
    }

    public function moveCashAction(): Action
    {
        return Action::make('moveCash')
            ->label('Retirar o agregar')
            ->color('gray')
            ->modalHeading('Retirar o agregar efectivo')
            ->schema([
                ToggleButtons::make('direction')->label('¿Qué hacés?')->options(['out' => 'Retiro efectivo', 'in' => 'Agrego efectivo'])->default('out')->inline()->required(),
                $this->amountField('amount', 'Monto')->minValue(1),
                TextInput::make('reason')->label('Motivo')->placeholder('Pago al proveedor de leche')->required()->maxLength(200),
            ])
            ->modalSubmitActionLabel('Registrar')
            ->modalCancelActionLabel('Volver')
            ->action(fn (array $data, CashDesk $desk) => $this->attempt(
                fn () => $desk->move(Money::toCents($data['amount']) * ($data['direction'] === 'out' ? -1 : 1), $data['reason'], auth()->user()),
                'Movimiento registrado.',
            ));
    }

    public function closeRegisterAction(): Action
    {
        return Action::make('closeRegister')
            ->label('Cerrar caja')
            ->icon(Heroicon::OutlinedLockClosed)
            ->modalDescription('Contá los billetes y monedas que hay en la caja y anotá el total.')
            ->schema([
                $this->amountField('counted', 'Efectivo contado'),
                TextInput::make('note')->label('Comentario (opcional)')->maxLength(200),
            ])
            ->modalSubmitActionLabel('Cerrar caja')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $data, CashDesk $desk): void {
                $this->attempt(function () use ($data, $desk): string {
                    $difference = $desk->close(Money::toCents($data['counted']), $data['note'] ?? null, auth()->user())->differenceCents();

                    return 'Caja cerrada. '.$this->describeDifference($difference);
                });
            });
    }

    public function describeDifference(int $cents): string
    {
        return match (true) {
            $cents === 0 => 'Cierra justo.',
            $cents > 0 => 'Sobran '.Money::format($cents).'.',
            default => 'Faltan '.Money::format(-$cents).'.',
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $register = CashRegister::query()->open()->with(['openedBy', 'movements.user'])->first();

        return [
            'register' => $register,
            'otherMethods' => $register?->payments()->whereNull('voided_at')->get()
                ->groupBy(fn (Payment $payment): string => $payment->method->getLabel())
                ->map(fn (Collection $payments): int => $payments->sum(fn (Payment $payment): int => $payment->totalCents()))
                ->except('Efectivo') ?? collect(),
            'closings' => CashRegister::query()->whereNotNull('closed_at')->with('closedBy')->latest('closed_at')->limit(self::CLOSINGS_SHOWN)->get(),
            'timezone' => config('ordering.timezone'),
        ];
    }

    private function amountField(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->helperText('En pesos, sin puntos ni centavos.')
            ->prefix('$')
            ->integer()
            ->minValue(0)
            ->maxValue(99_999_999)
            ->required();
    }

    /**
     * @param  Closure(): mixed  $change  What it returns replaces the message when it is text.
     */
    private function attempt(Closure $change, string $message = ''): void
    {
        try {
            $result = $change();
        } catch (CashRegisterException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(is_string($result) ? $result : $message)->send();
    }
}
