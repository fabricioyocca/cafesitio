<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;

/**
 * Printable ticket of a payment, with all its parts when it was split. The route is
 * registered inside the orders panel and only the cashier can open it.
 */
class PaymentTicketController extends Controller
{
    public function __invoke(Payment $payment): View
    {
        $payment = $payment->main()->load(['session.table', 'takeaway', 'orders.items', 'orders.guest', 'otherParts']);

        return view('filament.orders.ticket', [
            'payment' => $payment,
            'parts' => $payment->parts(),
            'tipCents' => $payment->parts()->sum(fn (Payment $part): int => $part->tipCents()),
            'totalCents' => $payment->parts()->sum(fn (Payment $part): int => $part->totalCents()),
            'settings' => SiteContent::get()['settings'],
            'ordersByGuest' => $payment->orders->sortBy('id')->groupBy('table_guest_id'),
        ]);
    }
}
