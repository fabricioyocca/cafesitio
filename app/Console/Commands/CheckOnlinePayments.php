<?php

namespace App\Console\Commands;

use App\Models\OnlineCheckout;
use App\Services\OnlinePayments;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Safety net for notifications that never arrive.
 */
#[Signature('payments:check-online')]
#[Description('Confirma con Mercado Pago los pagos iniciados en las últimas dos horas que siguen sin registrarse')]
class CheckOnlinePayments extends Command
{
    /**
     * Check each attempt. One that fails does not stop the rest.
     */
    public function handle(OnlinePayments $payments): int
    {
        if (! $payments->isAvailable()) {
            return self::SUCCESS;
        }

        OnlineCheckout::query()
            ->where('created_at', '>=', now()->subHours(2))
            ->whereDoesntHave('payments')
            ->eachById(function (OnlineCheckout $checkout) use ($payments): void {
                $payments->check($checkout);
            });

        return self::SUCCESS;
    }
}
