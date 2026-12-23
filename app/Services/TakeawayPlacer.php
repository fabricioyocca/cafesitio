<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\TakeawayMode;
use App\Exceptions\OrderCannotBePlacedException;
use App\Models\Order;
use App\Models\Takeaway;
use App\Support\CartLine;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Turns a takeaway cart into orders. What is prepared on the spot waits for its payment,
 * and what is made on request waits for the restaurant to accept it.
 */
class TakeawayPlacer
{
    public function __construct(
        private TableCart $cart,
        private TakeawayAccess $access,
        private PickupSchedule $schedule,
        private OnlinePayments $payments,
    ) {}

    /**
     * @param  Carbon|null  $prepaidPickupAt  Null means as soon as possible.
     * @param  Carbon|null  $requestPickupAt  Required when something is made on request.
     *
     * @throws OrderCannotBePlacedException
     */
    public function place(Takeaway $takeaway, string $name, string $phone, ?Carbon $prepaidPickupAt, ?Carbon $requestPickupAt, int $seenTotalCents): Takeaway
    {
        return DB::transaction(function () use ($takeaway, $name, $phone, $prepaidPickupAt, $requestPickupAt, $seenTotalCents): Takeaway {
            $takeaway = Takeaway::query()->lockForUpdate()->findOrFail($takeaway->id);
            $lines = $this->cart->lines($takeaway);

            if ($takeaway->placed_at || blank($takeaway->cart)) {
                throw new OrderCannotBePlacedException('No hay nada para enviar. Agregá algo de la carta.');
            }

            if ($lines->count() !== count($takeaway->cart) || $this->total($lines) !== $seenTotalCents) {
                throw new OrderCannotBePlacedException('La carta cambió mientras armabas el pedido. Revisalo y volvé a enviarlo.');
            }

            if (! $this->access->isAccepting()) {
                throw new OrderCannotBePlacedException('En este momento no estamos tomando pedidos para llevar. Probá más tarde.');
            }

            [$requested, $prepaid] = $lines->partition(fn (CartLine $line): bool => $line->product->takeaway_mode === TakeawayMode::OnRequest);

            if ($prepaid->isNotEmpty()) {
                $this->placePrepaid($takeaway, $prepaid, $prepaidPickupAt);
            }

            if ($requested->isNotEmpty()) {
                $this->placeRequest($takeaway, $requested, $requestPickupAt, $phone);
            }

            $takeaway->update(['name' => $name, 'phone' => $phone, 'cart' => [], 'placed_at' => now()]);

            return $takeaway;
        });
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     *
     * @throws OrderCannotBePlacedException
     */
    private function placePrepaid(Takeaway $takeaway, Collection $lines, ?Carbon $pickupAt): void
    {
        if (! $this->payments->isAvailable()) {
            throw new OrderCannotBePlacedException('Ahora no podemos cobrar por la web lo que se prepara en el momento. Dejá solo los encargos o acercate al local.');
        }

        if ($pickupAt === null && ! $this->schedule->isOpen()) {
            throw new OrderCannotBePlacedException('Ahora la cocina está cerrada. Elegí día y hora para retirar.');
        }

        $this->createOrder($takeaway, $lines, TakeawayMode::Prepaid, OrderStatus::AwaitingPayment, $pickupAt);
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     *
     * @throws OrderCannotBePlacedException
     */
    private function placeRequest(Takeaway $takeaway, Collection $lines, ?Carbon $pickupAt, string $phone): void
    {
        $waiting = Order::query()
            ->where('status', OrderStatus::Requested)
            ->whereRelation('takeaway', 'phone', $phone)
            ->count();

        if ($waiting >= config('ordering.takeaway.max_waiting_requests')) {
            throw new OrderCannotBePlacedException('Ya tenés varios encargos esperando respuesta. Cuando los confirmemos vas a poder pedir más.');
        }

        $this->createOrder($takeaway, $lines, TakeawayMode::OnRequest, OrderStatus::Requested, $pickupAt);
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     *
     * @throws OrderCannotBePlacedException
     */
    private function createOrder(Takeaway $takeaway, Collection $lines, TakeawayMode $mode, OrderStatus $status, ?Carbon $pickupAt): void
    {
        $problem = $pickupAt ? $this->schedule->problem($pickupAt, $mode) : null;

        if ($problem || (! $pickupAt && $mode === TakeawayMode::OnRequest)) {
            throw new OrderCannotBePlacedException($problem ?? 'Elegí día y hora para retirar el encargo.');
        }

        $takeaway->orders()->create([
            'business_date' => now(config('ordering.timezone'))->toDateString(),
            'takeaway_mode' => $mode,
            'status' => $status,
            'pickup_at' => $pickupAt?->copy()->utc(),
            'total' => Money::fromCents($this->total($lines)),
        ])->addLines($lines);
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     */
    private function total(Collection $lines): int
    {
        return $lines->sum(fn (CartLine $line): int => $line->totalCents());
    }
}
