<?php

namespace App\Http\Controllers;

use App\Exceptions\OnlinePaymentException;
use App\Http\Controllers\Concerns\ReportsOnlinePayment;
use App\Http\Middleware\EnsureTableGuest;
use App\Http\Requests\StartOnlinePaymentRequest;
use App\Models\DiningTable;
use App\Services\OnlinePayments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TablePaymentController extends Controller
{
    use ReportsOnlinePayment;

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

        return $checkout ? $this->toAccount($table)->with($this->paymentResult($checkout, $this->payments)) : $this->toAccount($table);
    }

    private function toAccount(DiningTable $table): RedirectResponse
    {
        return redirect()->to(route('table.cart', ['table' => $table->token]).'#pagar');
    }
}
