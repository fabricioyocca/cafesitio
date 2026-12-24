<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Printable ticket of a payment, with all its parts when it was split. The route is
 * registered inside the orders panel and only the cashier can open it.
 */
class PaymentTicketController extends Controller
{
    /**
     * The payment is looked up here, and not by the route, so only the ones of the branch in
     * the address are found.
     */
    public function __invoke(string $tenant, int $payment): View
    {
        Gate::authorize('viewAny', Payment::class);

        $payment = Payment::query()->findOrFail($payment)->main()->load(['session.table', 'takeaway', 'orders.items', 'orders.guest', 'otherParts', 'branch']);

        return view('filament.orders.ticket', [
            'payment' => $payment,
            'parts' => $payment->parts(),
            'tipCents' => $payment->parts()->sum(fn (Payment $part): int => $part->tipCents()),
            'totalCents' => $payment->parts()->sum(fn (Payment $part): int => $part->totalCents()),
            'address' => $payment->branch->fullAddress(),
            'ordersByGuest' => $payment->orders->sortBy('id')->groupBy('table_guest_id'),
        ]);
    }
}
