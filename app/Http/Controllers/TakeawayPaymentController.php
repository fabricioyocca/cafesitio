<?php

namespace App\Http\Controllers;

use App\Exceptions\OnlinePaymentException;
use App\Http\Controllers\Concerns\ReportsOnlinePayment;
use App\Http\Requests\StartOnlinePaymentRequest;
use App\Models\Takeaway;
use App\Services\OnlinePayments;
use Illuminate\Http\RedirectResponse;

class TakeawayPaymentController extends Controller
{
    use ReportsOnlinePayment;

    /**
     * Send the customer to Mercado Pago.
     */
    public function store(StartOnlinePaymentRequest $request, Takeaway $takeaway, OnlinePayments $payments): RedirectResponse
    {
        try {
            $checkout = $payments->startTakeaway($takeaway, $request->tipCents(), $request->seenTotalCents());
        } catch (OnlinePaymentException $exception) {
            return $this->backTo($takeaway)->with('payment_error', $exception->getMessage());
        }

        return redirect()->away($checkout->payment_url);
    }

    /**
     * Where the customer comes back to. What the address says about the payment is ignored.
     */
    public function show(Takeaway $takeaway, OnlinePayments $payments): RedirectResponse
    {
        $checkout = $takeaway->onlineCheckouts()->latest('id')->first();

        return $checkout ? $this->backTo($takeaway)->with($this->paymentResult($checkout, $payments)) : $this->backTo($takeaway);
    }

    private function backTo(Takeaway $takeaway): RedirectResponse
    {
        return redirect()->to($takeaway->url().'#pagar');
    }
}
