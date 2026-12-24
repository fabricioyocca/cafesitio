<?php

namespace App\Filament\Orders\Pages;

use App\Exceptions\CashRegisterException;
use App\Exceptions\MercadoPagoException;
use App\Filament\Orders\Concerns\NoticesOnlinePayments;
use App\Models\Payment;
use App\Models\TableSession;
use App\Services\OnlinePayments;
use App\Services\PaymentRecorder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;

/**
 * Money received in a day, including accounts that are already closed.
 */
class PaymentsBoard extends Page
{
    use NoticesOnlinePayments;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Cobros';

    protected static ?string $title = 'Cobros';

    protected static ?string $slug = 'cobros';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.orders.payments';

    #[Url(as: 'fecha')]
    public string $date = '';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Payment::class);
    }

    public function mount(): void
    {
        $this->date = $this->day()->toDateString();
    }

    public function voidPaymentAction(): Action
    {
        return Action::make('voidPayment')
            ->label('Anular')
            ->color('danger')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Anular el cobro')
            ->modalDescription('Lo que se había pagado vuelve a quedar como deuda de la cuenta. El cobro anulado sigue en la lista, sin sumar. Si se pagó con varios medios, se anulan todas las partes.')
            ->schema([
                TextInput::make('reason')->label('Motivo')->required()->maxLength(200),
            ])
            ->modalSubmitActionLabel('Sí, anular cobro')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, PaymentRecorder $payments): void {
                $payment = Payment::query()->findOrFail($arguments['payment']);

                try {
                    $isVoided = $payments->void($payment, $data['reason'], auth()->user());
                } catch (CashRegisterException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                if ($isVoided) {
                    Notification::make()->success()->title('Cobro anulado.')->send();
                } else {
                    Notification::make()->warning()->title('No se puede anular: la cuenta ya se cerró, el cobro ya estaba anulado o fue por Mercado Pago.')->send();
                }
            });
    }

    /**
     * Refunds are made in Mercado Pago. This asks for the current state of the payment.
     */
    public function recheckPaymentAction(): Action
    {
        return Action::make('recheckPayment')
            ->label('Comprobar devolución')
            ->color('gray')
            ->link()
            ->action(function (array $arguments, OnlinePayments $onlinePayments): void {
                $payment = Payment::query()->whereNotNull('external_id')->findOrFail($arguments['payment']);

                try {
                    $onlinePayments->checkPayment($payment->external_id);
                } catch (MercadoPagoException $exception) {
                    report($exception);
                    Notification::make()->danger()->title('Mercado Pago no respondió. Probá de nuevo en un momento.')->send();

                    return;
                }

                $payment->refresh()->isVoided()
                    ? Notification::make()->success()->title('Mercado Pago confirmó la devolución. El cobro quedó anulado.')->send()
                    : Notification::make()->info()->title('En Mercado Pago el pago sigue aprobado, sin devoluciones.')->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $payments = $this->payments();
        $valid = $payments->reject(fn (Payment $payment): bool => $payment->isVoided());

        return [
            'payments' => $payments,
            'total' => $valid->sum(fn (Payment $payment): int => $payment->totalCents()),
            'tips' => $valid->sum(fn (Payment $payment): int => $payment->tipCents()),
            'totalsByMethod' => $valid
                ->groupBy(fn (Payment $payment): string => $payment->method->getLabel())
                ->map(fn (Collection $group): int => $group->sum(fn (Payment $payment): int => $payment->totalCents())),
            'unpaidSessions' => $this->sessionsClosedWithDebt(),
            'timezone' => config('ordering.timezone'),
        ];
    }

    /**
     * @return Collection<int, Payment>
     */
    private function payments(): Collection
    {
        return Payment::query()
            ->whereDate('business_date', $this->day()->toDateString())
            ->with(['session.table', 'takeaway.orders', 'receivedBy', 'orders.guest', 'splitOf.orders.guest', 'otherParts'])
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, TableSession>
     */
    private function sessionsClosedWithDebt(): Collection
    {
        $start = $this->day();

        return TableSession::query()
            ->whereNotNull('unpaid_reason')
            ->where('closed_at', '>=', $start->copy()->utc())
            ->where('closed_at', '<', $start->copy()->addDay()->utc())
            ->with('table')
            ->withSum('unpaidOrders as debt', 'total')
            ->latest('closed_at')
            ->get();
    }

    /**
     * Start of the chosen day, or of today when the date is missing or invalid.
     */
    private function day(): Carbon
    {
        $timezone = config('ordering.timezone');

        return Carbon::canBeCreatedFromFormat($this->date, 'Y-m-d')
            ? Carbon::createFromFormat('Y-m-d', $this->date, $timezone)->startOfDay()
            : now($timezone)->startOfDay();
    }
}
