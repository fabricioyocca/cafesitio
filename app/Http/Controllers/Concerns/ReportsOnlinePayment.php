<?php

namespace App\Http\Controllers\Concerns;

use App\Models\OnlineCheckout;
use App\Services\OnlinePayments;
use App\Support\Money;

trait ReportsOnlinePayment
{
    /**
     * Confirm the attempt with Mercado Pago and say how it went.
     *
     * @return array<string, string> Message to flash.
     */
    private function paymentResult(OnlineCheckout $checkout, OnlinePayments $payments): array
    {
        $isAnswered = $payments->check($checkout);
        $payment = $checkout->payments()->whereNull('voided_at')->first();

        return match (true) {
            $payment !== null => ['payment_notice' => 'Recibimos tu pago de '.Money::format($payment->totalCents()).'. ¡Gracias!'],
            $isAnswered => ['payment_error' => 'Mercado Pago todavía no nos confirmó el pago. Si ya pagaste, esperá unos segundos y volvé a comprobar.'],
            default => ['payment_error' => 'No pudimos consultar a Mercado Pago. Probá de nuevo en un momento.'],
        };
    }
}
