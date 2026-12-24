<?php

namespace App\Filament\Orders\Pages;

use App\Enums\OrderStatus;
use App\Exceptions\PaymentCannotBeRecordedException;
use App\Filament\Orders\Concerns\ChargesAccounts;
use App\Filament\Orders\Concerns\NoticesOnlinePayments;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Takeaway;
use App\Services\OrderWorkflow;
use App\Services\PaymentRecorder;
use App\Services\TakeawayAccess;
use App\Services\TakeawayRequests;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Orders to take away: answer what is asked for on request, see what comes next and charge it.
 */
class TakeawaysBoard extends Page
{
    use ChargesAccounts, NoticesOnlinePayments;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'Para llevar';

    protected static ?string $title = 'Para llevar';

    protected static ?string $slug = 'para-llevar';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.orders.takeaways';

    /** @var list<int> */
    #[Locked]
    public array $knownRequestIds = [];

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', Takeaway::class);
    }

    public static function getNavigationBadge(): ?string
    {
        $requests = Order::query()->where('status', OrderStatus::Requested)->count();

        return $requests > 0 ? (string) $requests : null;
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Encargos por confirmar';
    }

    public function mount(): void
    {
        $this->knownRequestIds = $this->requestIds();
    }

    /**
     * Called every few seconds by the page.
     */
    public function refreshBoard(): void
    {
        if ($this->canManage()) {
            $this->checkForPayments();
        }

        $requestIds = $this->requestIds();

        if ($this->canManage() && array_diff($requestIds, $this->knownRequestIds) !== []) {
            $this->dispatch('order-alert');
        }

        if ($requestIds !== $this->knownRequestIds) {
            $this->dispatch('refresh-topbar');
        }

        $this->knownRequestIds = $requestIds;
    }

    public function toggleAcceptingAction(): Action
    {
        $isAccepting = app(TakeawayAccess::class)->isAccepting();

        return Action::make('toggleAccepting')
            ->label($isAccepting ? 'Pausar pedidos' : 'Volver a tomar pedidos')
            ->color($isAccepting ? 'gray' : 'primary')
            ->authorize(fn (): bool => $this->canManage())
            ->requiresConfirmation()
            ->modalHeading($isAccepting ? 'Pausar los pedidos para llevar' : 'Volver a tomar pedidos para llevar')
            ->modalDescription($isAccepting
                ? 'Los clientes no van a poder enviar pedidos nuevos hasta que los vuelvas a activar. Los que ya entraron siguen igual.'
                : 'Los clientes van a poder pedir de nuevo desde la web.')
            ->modalSubmitActionLabel($isAccepting ? 'Sí, pausar' : 'Sí, activar')
            ->modalCancelActionLabel('Volver')
            ->action(fn (): bool => Filament::getTenant()->update(['accepts_takeaway' => ! $isAccepting]));
    }

    public function acceptAction(): Action
    {
        return Action::make('accept')
            ->label('Aceptar')
            ->icon(Heroicon::OutlinedCheck)
            ->authorize(fn (array $arguments): bool => Gate::allows('answerRequest', $this->order($arguments)))
            ->action(function (array $arguments, TakeawayRequests $requests): void {
                $order = $this->order($arguments);

                if ($requests->accept($order, auth()->user())) {
                    $this->suggestMessage($order, 'Encargo aceptado', "¡confirmamos tu encargo {$order->displayNumber()}! Lo retirás {$this->pickupTime($order)} y lo pagás en el local.");
                } else {
                    $this->warnAboutChange($order);
                }
            });
    }

    public function rejectAction(): Action
    {
        return Action::make('reject')
            ->label(fn (array $arguments): string => $this->order($arguments)->status === OrderStatus::Requested ? 'Rechazar' : 'Cancelar')
            ->color('danger')
            ->link()
            ->authorize(fn (array $arguments): bool => Gate::allows('answerRequest', $this->order($arguments)))
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => "No preparar el encargo {$this->order($arguments)->displayNumber()}")
            ->modalDescription('El cliente ve el motivo en la página de su pedido. No se puede deshacer.')
            ->schema([
                TextInput::make('reason')->label('Motivo')->placeholder('No llegamos para esa fecha')->required()->maxLength(200),
            ])
            ->modalSubmitActionLabel('Sí, no prepararlo')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, TakeawayRequests $requests): void {
                $order = $this->order($arguments);

                if ($requests->reject($order, $data['reason'], auth()->user())) {
                    $this->suggestMessage($order, 'Encargo cancelado', "no vamos a poder preparar tu encargo {$order->displayNumber()}: {$data['reason']}.");
                } else {
                    $this->warnAboutChange($order);
                }
            });
    }

    public function chargeAction(): Action
    {
        return Action::make('charge')
            ->label('Cobrar')
            ->icon(Heroicon::OutlinedBanknotes)
            ->authorize(fn (): bool => Gate::allows('create', Payment::class))
            ->modalHeading(fn (array $arguments): string => "Cobrar {$this->order($arguments)->displayNumber()} a {$this->order($arguments)->takeaway->name}")
            ->modalWidth(Width::Large)
            ->schema(fn (array $arguments): array => [
                ...$this->paymentFields(fn (): int => Money::toCents($this->order($arguments)->total)),
            ])
            ->modalSubmitActionLabel('Registrar cobro')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, array $data, PaymentRecorder $payments, Action $action): void {
                $order = $this->order($arguments);
                $tipCents = $this->pesosToCents($data['tip'] ?? null);

                try {
                    $payment = $payments->record(
                        $order->takeaway,
                        $order->takeaway->ordersToCharge()->whereKey($order->id)->pluck('id')->all(),
                        $this->payWith($data, Money::toCents($order->total) + $tipCents),
                        $tipCents,
                        auth()->user(),
                        $this->cashReceivedCents($data),
                    );
                } catch (PaymentCannotBeRecordedException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                $this->announceCharge($payment);
            });
    }

    public function deliver(int $orderId): void
    {
        $order = $this->order(['order' => $orderId]);

        if (! app(OrderWorkflow::class)->move($order, OrderStatus::Ready, OrderStatus::Delivered, auth()->user())) {
            $order->isPaid()
                ? $this->warnAboutChange($order)
                : Notification::make()->warning()->title("Falta cobrar el pedido {$order->displayNumber()}.")->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $orders = $this->orders();

        return [
            'user' => auth()->user(),
            'canManage' => $this->canManage(),
            'canCharge' => Gate::allows('create', Payment::class),
            'isAccepting' => app(TakeawayAccess::class)->isAccepting(),
            'requests' => $orders->where('status', OrderStatus::Requested)->sortBy('pickup_at'),
            'upcoming' => $orders->where('status', '!=', OrderStatus::Requested)->sortBy(fn (Order $order): int => $order->dueAt()->getTimestamp()),
        ];
    }

    /**
     * What is not finished yet, plus anything handed over whose payment was voided.
     *
     * @return Collection<int, Order>
     */
    private function orders(): Collection
    {
        return Order::query()
            ->whereNotNull('takeaway_id')
            ->where(fn ($query) => $query
                ->whereIn('status', [OrderStatus::Requested, ...OrderStatus::active()])
                ->orWhere(fn ($query) => $query->where('status', OrderStatus::Delivered)->whereNull('payment_id')))
            ->with(['items', 'takeaway'])
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function order(array $arguments): Order
    {
        return Order::query()->whereNotNull('takeaway_id')->with('takeaway')->findOrFail($arguments['order']);
    }

    /**
     * @return list<int>
     */
    private function requestIds(): array
    {
        return Order::query()->where('status', OrderStatus::Requested)->orderBy('id')->pluck('id')->all();
    }

    private function canManage(): bool
    {
        return Gate::allows('manage', Takeaway::class);
    }

    /**
     * The customer is told by the staff, from the restaurant's own WhatsApp.
     */
    private function suggestMessage(Order $order, string $title, string $message): void
    {
        $this->dispatch('refresh-topbar');

        Notification::make()
            ->success()
            ->title("{$title}: {$order->displayNumber()}")
            ->body("Avisale a {$order->takeaway->name}.")
            ->persistent()
            ->actions([
                Action::make('whatsapp')
                    ->label('Avisar por WhatsApp')
                    ->button()
                    ->url($order->takeaway->whatsappUrl("Hola {$order->takeaway->name}, {$message} — MANINA"), shouldOpenInNewTab: true),
            ])
            ->send();
    }

    private function pickupTime(Order $order): string
    {
        return mb_strtolower($order->pickupLabel());
    }

    private function warnAboutChange(Order $order): void
    {
        Notification::make()
            ->warning()
            ->title("No se pudo cambiar el pedido {$order->displayNumber()}.")
            ->body('Otra persona ya lo cambió, está pagado o pasó su hora de retiro.')
            ->send();
    }
}
