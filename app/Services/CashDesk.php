<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Exceptions\CashRegisterException;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Keeps track of the cash that should be in the drawer.
 */
class CashDesk
{
    /**
     * The database only allows one open register per branch, even if two people open it at once.
     *
     * @throws AuthorizationException
     * @throws CashRegisterException
     */
    public function open(int $openingCents, User $user): CashRegister
    {
        Gate::forUser($user)->authorize('manage', CashRegister::class);

        try {
            return CashRegister::query()->create([
                'opening_amount' => Money::fromCents($openingCents),
                'opened_by' => $user->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new CashRegisterException('La caja ya está abierta.');
        }
    }

    /**
     * Put cash in, or take it out when the amount is negative.
     *
     * @throws AuthorizationException
     * @throws CashRegisterException
     */
    public function move(int $cents, string $reason, User $user): CashMovement
    {
        Gate::forUser($user)->authorize('manage', CashRegister::class);

        return DB::transaction(function () use ($cents, $reason, $user): CashMovement {
            $register = $this->current();

            if ($register->expectedCents() + $cents < 0) {
                throw new CashRegisterException('En la caja no hay tanto efectivo.');
            }

            return $register->movements()->create(['amount' => Money::fromCents($cents), 'reason' => $reason, 'user_id' => $user->id]);
        });
    }

    /**
     * Close with the money somebody counted. The expected amount is kept as it was then.
     *
     * @throws AuthorizationException
     * @throws CashRegisterException
     */
    public function close(int $countedCents, ?string $note, User $user): CashRegister
    {
        Gate::forUser($user)->authorize('manage', CashRegister::class);

        return DB::transaction(function () use ($countedCents, $note, $user): CashRegister {
            $register = $this->current();

            $register->update([
                'is_open' => null,
                'expected_amount' => Money::fromCents($register->expectedCents()),
                'counted_amount' => Money::fromCents($countedCents),
                'closed_by' => $user->id,
                'closed_at' => now(),
                'note' => $note,
            ]);

            return $register;
        });
    }

    /**
     * Voiding a cash payment of a shift that was already counted takes the money out of the
     * current drawer. When the shift is still open its sales go down by themselves.
     *
     * @throws CashRegisterException
     */
    public function returnVoided(Payment $payment, User $user): void
    {
        if ($payment->method !== PaymentMethod::Cash || $payment->cash_register_id === null) {
            return;
        }

        $register = CashRegister::query()->whereBelongsTo($payment->branch)->open()->lockForUpdate()->first()
            ?? throw new CashRegisterException('La caja está cerrada. Abrila para devolver el efectivo de este cobro.');

        if ($payment->cash_register_id !== $register->id) {
            $register->movements()->create([
                'amount' => Money::fromCents(-$payment->totalCents()),
                'reason' => "Anulación del cobro {$payment->ticketNumber()}",
                'user_id' => $user->id,
            ]);
        }
    }

    /**
     * @throws CashRegisterException
     */
    private function current(): CashRegister
    {
        return CashRegister::query()->open()->lockForUpdate()->first()
            ?? throw new CashRegisterException('La caja está cerrada.');
    }
}
