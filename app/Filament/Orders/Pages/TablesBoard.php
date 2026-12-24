<?php

namespace App\Filament\Orders\Pages;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentCannotBeRecordedException;
use App\Exceptions\TableHasDebtException;
use App\Filament\Orders\Concerns\ChargesAccounts;
use App\Filament\Orders\Concerns\NoticesOnlinePayments;
use App\Filament\Orders\Concerns\NoticesTableCalls;
use App\Filament\Orders\Concerns\TakesOrders;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TableCall;
use App\Models\TableSession;
use App\Services\OnlinePayments;
use App\Services\PaymentRecorder;
use App\Services\TableAccess;
use App\Services\TableSessionManager;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Tables of the restaurant: open them, hand out the code and see what each person ordered.
 */
class TablesBoard extends Page
{
    use ChargesAccounts, NoticesOnlinePayments, NoticesTableCalls, TakesOrders;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Mesas';

    protected static ?string $title = 'Mesas';

    protected static ?string $slug = 'mesas';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.orders.tables';

    /**
     * Unpaid orders when the payment form was opened. Only these are charged, so an order
     * that arrives meanwhile stays as debt instead of slipping into the payment.
     *
     * @var list<int>
     */
    #[Locked]
    public array $orderIdsToCharge = [];

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', TableSession::class);
    }

    /**
     * Called every few seconds by the page.
     */
    public function refreshBoard(): void
    {
        $this->checkForPayments();
        $this->noticeTableCalls();
    }

    public function attendCall(int $callId): void
    {
        Gate::authorize('attendCalls', TableSession::class);

        TableCall::query()->whereKey($callId)->whereNull('attended_at')->update(['attended_at' => now(), 'attended_by' => auth()->id()]);
    }

    public function openTableAction(): Action
    {
        return Action::make('openTable')
            ->label('Abrir mesa')
            ->icon(Heroicon::OutlinedLockOpen)
            ->authorize(fn (): bool => Gate::allows('create', TableSession::class))
            ->action(function (array $arguments, TableSessionManager $sessions): void {
                $table = DiningTable::query()->active()->findOrFail($arguments['table']);
                $session = $sessions->open($table, auth()->user());

                Notification::make()->success()->title("{$table->name()} abierta. Código: {$session->code}")->send();
            });
    }

    public function renewCodeAction(): Action
    {
        return Action::make('renewCode')
            ->label('Código nuevo')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Generar un código nuevo')
            ->modalDescription('El código anterior deja de servir para entrar. Los clientes que ya entraron siguen conectados.')
            ->action(function (array $arguments, TableSessionManager $sessions): void {
                $session = $this->openSession($arguments);

                if ($session) {
                    Gate::authorize('renewCode', $session);
                    $sessions->renewCode($session);
                }
            });
    }

    public function viewAccountsAction(): Action
    {
        return Action::make('viewAccounts')
            ->label('Ver cuentas')
            ->color('gray')
            ->modalHeading(fn (array $arguments): string => 'Cuentas de la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalContent(fn (array $arguments): View => view('filament.orders.accounts', [
                'guests' => $this->openSession($arguments)?->guests()->with('billableOrders.items')->orderBy('id')->get() ?? collect(),
                'payments' => $this->openSession($arguments)?->payments()->whereNull('voided_at')->orderBy('id')->get() ?? collect(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar');
    }

    public function chargeTableAction(): Action
    {
        return Action::make('chargeTable')
            ->label('Cobrar')
            ->icon(Heroicon::OutlinedBanknotes)
            ->authorize(fn (): bool => Gate::allows('create', Payment::class))
            ->modalHeading(fn (array $arguments): string => 'Cobrar la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalWidth(Width::Large)
            ->mountUsing(function (array $arguments, Schema $schema): void {
                $session = $this->openSession($arguments);

                if ($session && app(OnlinePayments::class)->isAvailable()) {
                    app(OnlinePayments::class)->checkAccount($session);
                }

                $this->orderIdsToCharge = $session?->unpaidOrders()->pluck('orders.id')->all() ?? [];

                $schema->fill(['guests' => $this->ordersToCharge()->pluck('table_guest_id')->unique()->values()->all()]);
            })
            ->schema(fn (array $arguments): array => [
                Text::make('Alguien de la mesa está pagando ahora con Mercado Pago. Preguntá antes de cobrar, para no cobrar dos veces.')
                    ->color('danger')
                    ->visible((bool) $this->openSession($arguments)?->onlineCheckouts()->active()->exists()),
                CheckboxList::make('guests')
                    ->label('Qué cuentas se pagan')
                    ->options(fn (): array => $this->ordersToCharge()
                        ->groupBy('table_guest_id')
                        ->map(fn (EloquentCollection $orders): string => "{$orders->first()->guest->name} — ".Money::format($this->totalCents($orders)))
                        ->all())
                    ->required()
                    ->live(),
                ...$this->paymentFields(),
                Text::make(fn (Get $get): string => 'Total a cobrar: '.Money::format(
                    $this->totalCents($this->ordersToCharge($get('guests') ?? [])) + $this->tipCents($get('tip'))
                ))->size(TextSize::Large)->weight(FontWeight::Bold)->color('primary'),
            ])
            ->modalSubmitActionLabel('Registrar cobro')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, PaymentRecorder $payments): void {
                $session = $this->openSession($arguments);

                if (! $session) {
                    return;
                }

                try {
                    $payment = $payments->record(
                        $session,
                        $this->ordersToCharge($data['guests'])->modelKeys(),
                        PaymentMethod::from($data['method']),
                        $this->tipCents($data['tip']),
                        auth()->user(),
                    );
                } catch (PaymentCannotBeRecordedException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                $this->warnAboutClosedRegister($payment);
                app(OnlinePayments::class)->expireObsolete($session);
                $isSettled = $session->unpaidOrders()->doesntExist();

                Notification::make()
                    ->success()
                    ->title('Cobro registrado: '.Money::format($payment->totalCents()))
                    ->body($isSettled ? "La {$session->table->name()} no debe nada. Ya se puede cerrar." : 'Todavía queda consumo sin cobrar en la mesa.')
                    ->actions([$this->ticketAction($payment)])
                    ->send();
            });
    }

    public function closeTableAction(): Action
    {
        return Action::make('closeTable')
            ->label('Cerrar mesa')
            ->color('danger')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Cerrar la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalDescription(fn (array $arguments): string => $this->closingSummary($this->openSession($arguments)))
            ->schema(fn (array $arguments): array => $this->openSession($arguments)?->unpaidOrders()->exists() ? [
                TextInput::make('unpaid_reason')->label('¿Por qué se cierra sin cobrar?')->required()->maxLength(200),
            ] : [])
            ->modalSubmitActionLabel('Sí, cerrar mesa')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, TableSessionManager $sessions): void {
                $session = $this->openSession($arguments);

                if (! $session) {
                    return;
                }

                try {
                    $sessions->close($session, auth()->user(), $data['unpaid_reason'] ?? null);
                } catch (AuthorizationException) {
                    Notification::make()->danger()->title('La mesa tiene consumo sin cobrar. La tiene que cerrar caja.')->send();

                    return;
                } catch (TableHasDebtException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->body('Cobrala, o volvé a cerrar y explicá el motivo.')->send();

                    return;
                }

                app(OnlinePayments::class)->expireObsolete($session);
                Notification::make()->success()->title("{$session->table->name()} cerrada.")->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $access = app(TableAccess::class);

        return [
            'sectors' => $this->tables()->groupBy('sector'),
            'calls' => $this->pendingCalls(),
            'isBlocked' => fn (DiningTable $table): bool => $access->isBlocked($table),
        ];
    }

    /**
     * Active tables, plus any other that was left open.
     *
     * @return Collection<int, DiningTable>
     */
    private function tables(): Collection
    {
        return DiningTable::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereHas('openSession'))
            ->with(['openSession' => fn ($query) => $query
                ->withCount(['guests', 'pendingOrders', 'onlineCheckouts as active_checkouts_count' => fn ($query) => $query->active()])
                ->withSum('billableOrders as consumption', 'total')
                ->withSum('unpaidOrders as debt', 'total')])
            ->orderBy('number')
            ->get();
    }

    /**
     * Orders in the payment being recorded, optionally only those of some customers.
     *
     * @param  list<int|string>|null  $guestIds
     * @return EloquentCollection<int, Order>
     */
    private function ordersToCharge(?array $guestIds = null): EloquentCollection
    {
        return Order::query()
            ->whereKey($this->orderIdsToCharge)
            ->when($guestIds !== null, fn ($query) => $query->whereIn('table_guest_id', $guestIds))
            ->with('guest')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  EloquentCollection<int, Order>  $orders
     */
    private function totalCents(EloquentCollection $orders): int
    {
        return $orders->sum(fn (Order $order): int => Money::toCents($order->total));
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function openSession(array $arguments): ?TableSession
    {
        return TableSession::query()
            ->where('dining_table_id', $arguments['table'])
            ->where('is_open', true)
            ->with('table')
            ->first();
    }

    private function closingSummary(?TableSession $session): string
    {
        if (! $session) {
            return 'La mesa ya está cerrada.';
        }

        $debt = Money::toCents($session->unpaidOrders()->sum('total'));
        $pending = $session->pendingOrders()->count();

        return ($debt > 0 ? 'Falta cobrar '.Money::format($debt).'. ' : 'No debe nada. ')
            .($pending > 0 ? "Atención: hay {$pending} sin entregar. " : '')
            .'El código deja de servir y los clientes ya no pueden pedir.';
    }
}
