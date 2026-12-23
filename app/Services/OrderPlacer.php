<?php

namespace App\Services;

use App\Exceptions\OrderCannotBePlacedException;
use App\Models\Order;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Support\CartLine;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class OrderPlacer
{
    private const NUMBER_ATTEMPTS = 5;

    public function __construct(private TableCart $cart) {}

    /**
     * Turn the customer's cart into an order. The total they saw is only compared
     * with the real one: prices never come from the browser.
     *
     * @throws OrderCannotBePlacedException
     */
    public function place(TableGuest $guest, int $seenTotalCents): Order
    {
        return retry(
            self::NUMBER_ATTEMPTS,
            fn (): Order => DB::transaction(fn (): Order => $this->createOrder($guest->id, $seenTotalCents)),
            when: fn (\Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException,
        );
    }

    /**
     * @throws OrderCannotBePlacedException
     */
    private function createOrder(int $guestId, int $seenTotalCents): Order
    {
        $guest = TableGuest::query()->lockForUpdate()->findOrFail($guestId);
        $session = TableSession::query()->lockForUpdate()->findOrFail($guest->table_session_id);

        if (! $session->is_open) {
            throw new OrderCannotBePlacedException('La mesa ya está cerrada. Consultá al personal.');
        }

        $lines = $this->cart->lines($guest);

        if (blank($guest->cart)) {
            throw new OrderCannotBePlacedException('No hay nada para enviar. Agregá algo de la carta.');
        }

        $totalCents = $lines->sum(fn (CartLine $line): int => $line->totalCents());

        if ($lines->count() !== count($guest->cart) || $totalCents !== $seenTotalCents) {
            throw new OrderCannotBePlacedException('La carta cambió mientras armabas el pedido. Revisalo y volvé a enviarlo.');
        }

        $businessDate = now(config('ordering.timezone'))->toDateString();

        $order = Order::query()->create([
            'table_guest_id' => $guest->id,
            'business_date' => $businessDate,
            'number' => Order::query()->whereDate('business_date', $businessDate)->max('number') + 1,
            'total' => Money::fromCents($totalCents),
        ]);

        $order->items()->createMany($lines->map(fn (CartLine $line): array => [
            'product_id' => $line->product->id,
            'name' => $line->product->name,
            'quantity' => $line->quantity,
            'unit_price' => Money::fromCents($line->unitCents()),
            'removed_ingredients' => $line->removedIngredients(),
            'extras' => $line->extras(),
            'note' => $line->note,
        ]));

        $guest->update(['cart' => []]);

        return $order;
    }
}
