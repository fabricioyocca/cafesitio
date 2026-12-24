<?php

namespace App\Filament\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Orders\Concerns\NoticesTableCalls;
use App\Models\Order;
use App\Services\OnlinePayments;
use App\Services\OrderWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;

/**
 * Live board with the orders the kitchen has to prepare and the staff has to deliver.
 */
class OrdersBoard extends Page
{
    use NoticesTableCalls;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?string $title = 'Pedidos';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.orders.board';

    /** @var list<int> */
    #[Locked]
    public array $knownOrderIds = [];

    public static function getRoutePath(Panel $panel): string
    {
        return '/';
    }

    public function mount(): void
    {
        $this->knownOrderIds = $this->orderIdsToNotice();
    }

    /**
     * Called every few seconds by the page. Plays a sound when something new needs attention.
     */
    public function checkForOrders(): void
    {
        // What is paid beforehand reaches the kitchen when its payment is confirmed.
        app(OnlinePayments::class)->checkRecent();
        $this->noticeTableCalls();

        $orderIds = $this->orderIdsToNotice();

        if (array_diff($orderIds, $this->knownOrderIds) !== []) {
            $this->dispatch('order-alert');
        }

        $this->knownOrderIds = $orderIds;
    }

    public function move(int $orderId, string $from, string $to): void
    {
        $this->moveOrder($orderId, OrderStatus::from($from), OrderStatus::from($to));
    }

    public function cancelOrderAction(): Action
    {
        return Action::make('cancelOrder')
            ->label('Cancelar')
            ->color('danger')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Cancelar pedido '.Order::query()->find($arguments['order'])?->displayNumber())
            ->modalDescription('El pedido sale de la pantalla y se descuenta de la cuenta del cliente. No se puede deshacer.')
            ->modalSubmitActionLabel('Sí, cancelar pedido')
            ->modalCancelActionLabel('Volver')
            ->action(fn (array $arguments) => $this->moveOrder($arguments['order'], OrderStatus::from($arguments['from']), OrderStatus::Cancelled));
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $orders = $this->activeOrders();
        $user = auth()->user();

        return [
            'user' => $user,
            'requestsCount' => $user->servesTables() ? Order::query()->where('status', OrderStatus::Requested)->count() : 0,
            'calls' => $this->pendingCalls(),
            'tablesUrl' => TablesBoard::getUrl(),
            'takeawaysUrl' => TakeawaysBoard::getUrl(),
            'columns' => collect(OrderStatus::active())->map(fn (OrderStatus $status): array => [
                'status' => $status,
                'orders' => $orders->where('status', $status),
            ]),
        ];
    }

    private function moveOrder(int $orderId, OrderStatus $from, OrderStatus $to): void
    {
        $order = Order::query()->findOrFail($orderId);

        if ($to === OrderStatus::Cancelled && $order->isPaid()) {
            Notification::make()->warning()->title("El pedido {$order->displayNumber()} ya está pagado. Primero hay que anular el cobro.")->send();

            return;
        }

        if (! app(OrderWorkflow::class)->move($order, $from, $to, auth()->user())) {
            Notification::make()->warning()->title("Otra persona ya cambió el pedido {$order->displayNumber()}.")->send();
        }

        $this->knownOrderIds = $this->orderIdsToNotice();
    }

    /**
     * @return Collection<int, Order>
     */
    private function activeOrders(): Collection
    {
        return Order::query()
            ->onBoard()
            ->with(['items', 'guest.session.table', 'takeaway', 'takenBy'])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Order $order): int => $order->dueAt()->getTimestamp());
    }

    /**
     * The kitchen listens for new orders, and whoever serves the tables for finished
     * ones and for what customers ask for on request.
     *
     * @return list<int>
     */
    private function orderIdsToNotice(): array
    {
        $user = auth()->user();
        $status = $user->servesTables() && ! $user->managesBranch() ? OrderStatus::Ready : OrderStatus::New;
        $orders = Order::query()->onBoard()->where('status', $status)->pluck('id');

        return $user->servesTables()
            ? $orders->merge(Order::query()->where('status', OrderStatus::Requested)->pluck('id'))->all()
            : $orders->all();
    }
}
