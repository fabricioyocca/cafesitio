<?php

namespace App\Services;

use App\Exceptions\TableHasDebtException;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Opens and closes tables on behalf of the staff.
 */
class TableSessionManager
{
    /**
     * Open the table, or return the session that is already open.
     */
    public function open(DiningTable $table, ?User $openedBy = null): TableSession
    {
        return DB::transaction(function () use ($table, $openedBy): TableSession {
            DiningTable::query()->lockForUpdate()->findOrFail($table->id);

            $session = $table->openSession()->first();

            if ($session) {
                return $session;
            }

            return $table->sessions()->create([
                'opened_by' => $openedBy?->id,
                'code' => $this->newCode(),
            ]);
        });
    }

    /**
     * Replace the code and lift any block caused by failed attempts. Customers
     * who already joined keep their access.
     */
    public function renewCode(TableSession $session): void
    {
        $session->update(['code' => $this->newCode(except: $session->code)]);
    }

    /**
     * Close the table. The code and every tab opened with it stop working. The
     * permission is checked with the session locked, so an order cannot slip in.
     * Leaving something unpaid needs a reason, which stays on record.
     *
     * @throws AuthorizationException
     * @throws TableHasDebtException
     */
    public function close(TableSession $session, User $closedBy, ?string $unpaidReason = null): void
    {
        DB::transaction(function () use ($session, $closedBy, $unpaidReason): void {
            TableSession::query()->lockForUpdate()->findOrFail($session->id);
            Gate::forUser($closedBy)->authorize('close', $session);

            $hasDebt = $session->unpaidOrders()->exists();

            if ($hasDebt && blank($unpaidReason)) {
                throw new TableHasDebtException('La mesa tiene consumo sin cobrar.');
            }

            $session->update([
                'is_open' => null,
                'closed_at' => now(),
                'closed_by' => $closedBy->id,
                'unpaid_reason' => $hasDebt ? $unpaidReason : null,
            ]);
        });
    }

    private function newCode(?string $except = null): string
    {
        do {
            $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while ($code === $except);

        return $code;
    }
}
