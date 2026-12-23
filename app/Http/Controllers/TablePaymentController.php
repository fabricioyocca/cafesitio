<?php

namespace App\Http\Controllers;

use App\Exceptions\OnlinePaymentException;
use App\Http\Middleware\EnsureTableGuest;
use App\Http\Requests\StartOnlinePaymentRequest;
use App\Models\DiningTable;
use App\Services\OnlinePayments;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TablePaymentController extends Controller
{
    public function __construct(private OnlinePayments $payments) {}

    /**
     * Send the customer to Mercado Pago.
     */
    public function store(StartOnlinePaymentRequest $request, DiningTable $table): RedirectResponse
    {
        try {
            $checkout = $this->payments->start(
                EnsureTableGuest::guest($request),
                $request->isWholeTable(),
                $request->tipCents(),
                $request->seenTotalCents(),
            );
        } catch (OnlinePaymentException $exception) {
            return $this->toAccount($table)->with('payment_error', $exception->getMessage());
        }

        return redirect()->away($checkout->payment_url);
    }

    /**
     * Where the customer comes back to. What the address says about the payment is ignored.
     */
    public function show(Request $request, DiningTable $table): RedirectResponse
    {
        $checkout = EnsureTableGuest::guest($request)->onlineCheckouts()->latest('id')->first();

        if (! $checkout) {
            return $this->toAccount($table);
        }

        $isAnswered = $this->payments->check($checkout);
        $payment = $checkout->payments()->whereNull('voided_at')->first();

        return match (true) {
            $payment !== null => $this->toAccount($table)->with('payment_notice', 'Recibimos tu pago de '.Money::format($payment->totalCents()).'. ¡Gracias!'),
            $isAnswered => $this->toAccount($table)->with('payment_error', 'Mercado Pago todavía no nos confirmó el pago. Si ya pagaste, esperá unos segundos y volvé a comprobar.'),
            default => $this->toAccount($table)->with('payment_error', 'No pudimos consultar a Mercado Pago. Probá de nuevo en un momento.'),
        };
    }

    private function toAccount(DiningTable $table): RedirectResponse
    {
        return redirect()->to(route('table.cart', ['table' => $table->token]).'#pagar');
    }
}
