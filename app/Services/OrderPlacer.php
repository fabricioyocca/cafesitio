<?php

namespace App\Services;

use App\Exceptions\OrderCannotBePlacedException;
use App\Models\Branch;
use App\Models\Order;
use App\Models\TableGuest;
use App\Models\TableSession;
use App\Models\User;
use App\Support\CartLine;
use App\Support\Money;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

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
        return $this->retryNumber(fn (): Order => $this->createOrder($guest->id, $seenTotalCents));
    }

    /**
     * Order on behalf of someone who tells a member of the staff what they want. It goes to
     * the account of a customer already at the table, or to a new one without a phone. The
     * cart that customer may be filling on their phone is left alone.
     *
     * @param  list<array{key: string, product_id: int, quantity: int, option_ids: list<int>, note: ?string}>  $entries
     *
     * @throws AuthorizationException
     * @throws OrderCannotBePlacedException
     */
    public function placeByStaff(TableSession $session, ?int $guestId, string $newGuestName, array $entries, User $takenBy): Order
    {
        Gate::forUser($takenBy)->authorize('takeOrder', $session);

        return $this->retryNumber(function () use ($session, $guestId, $newGuestName, $entries, $takenBy): Order {
            $session = $this->lockOpenSession($session->id);
            $lines = $this->cart->resolve($entries);

            if ($lines->isEmpty() || $lines->count() !== count($entries)) {
                throw new OrderCannotBePlacedException('Algo de lo elegido ya no está disponible. Revisá el pedido.');
            }

            $guest = $guestId
                ? $session->guests()->findOrFail($guestId)
                : $session->guests()->create(['name' => $newGuestName, 'token_hash' => hash('sha256', Str::random(40))]);

            return $this->store($guest, $lines, $takenBy);
        });
    }

    /**
     * Orders of a branch are numbered one at a time. The unique index has the last word, for
     * databases that cannot lock a row: whoever arrives second tries again.
     *
     * @param  Closure(): Order  $create
     */
    private function retryNumber(Closure $create): Order
    {
        return retry(
            self::NUMBER_ATTEMPTS,
            fn (): Order => DB::transaction($create, attempts: self::NUMBER_ATTEMPTS),
            when: fn (\Throwable $exception): bool => $exception instanceof UniqueConstraintViolationException,
        );
    }

    /**
     * @throws OrderCannotBePlacedException
     */
    private function createOrder(int $guestId, int $seenTotalCents): Order
    {
        $guest = TableGuest::query()->lockForUpdate()->findOrFail($guestId);
        $this->lockOpenSession($guest->table_session_id);

        $lines = $this->cart->lines($guest);

        if (blank($guest->cart)) {
            throw new OrderCannotBePlacedException('No hay nada para enviar. Agregá algo de la carta.');
        }

        $totalCents = $lines->sum(fn (CartLine $line): int => $line->totalCents());

        if ($lines->count() !== count($guest->cart) || $totalCents !== $seenTotalCents) {
            throw new OrderCannotBePlacedException('La carta cambió mientras armabas el pedido. Revisalo y volvé a enviarlo.');
        }

        $order = $this->store($guest, $lines);
        $guest->update(['cart' => []]);

        return $order;
    }

    /**
     * @throws OrderCannotBePlacedException
     */
    private function lockOpenSession(int $sessionId): TableSession
    {
        $session = TableSession::query()->lockForUpdate()->findOrFail($sessionId);

        if (! $session->is_open) {
            throw new OrderCannotBePlacedException('La mesa ya está cerrada. Consultá al personal.');
        }

        return $session;
    }

    /**
     * @param  Collection<int, CartLine>  $lines
     */
    private function store(TableGuest $guest, Collection $lines, ?User $takenBy = null): Order
    {
        $businessDate = now(config('ordering.timezone'))->toDateString();
        $branch = Branch::query()->lockForUpdate()->findOrFail($guest->session->branch_id);

        $order = Order::query()->create([
            'table_guest_id' => $guest->id,
            'business_date' => $businessDate,
            'number' => Order::query()->whereBelongsTo($branch)->onDate($businessDate)->max('number') + 1,
            'total' => Money::fromCents($lines->sum(fn (CartLine $line): int => $line->totalCents())),
            'taken_by' => $takenBy?->id,
        ]);

        $order->addLines($lines);

        return $order;
    }
}
