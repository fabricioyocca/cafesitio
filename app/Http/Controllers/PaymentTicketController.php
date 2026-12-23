<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;

/**
 * Printable ticket of a payment. The route is registered inside the orders panel and
 * only the cashier can open it.
 */
class PaymentTicketController extends Controller
{
    public function __invoke(Payment $payment): View
    {
        $payment->load(['session.table', 'takeaway', 'orders.items', 'orders.guest']);

        return view('filament.orders.ticket', [
            'payment' => $payment,
            'settings' => SiteContent::get()['settings'],
            'ordersByGuest' => $payment->orders->sortBy('id')->groupBy('table_guest_id'),
        ]);
    }
}
