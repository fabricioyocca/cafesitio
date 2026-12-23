<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Exceptions\OrderCannotBePlacedException;
use App\Http\Requests\PlaceTakeawayRequest;
use App\Models\Order;
use App\Models\Takeaway;
use App\Services\OnlinePayments;
use App\Services\TakeawayAccess;
use App\Services\TakeawayPlacer;
use App\Support\Money;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TakeawayController extends Controller
{
    /**
     * Send the cart to the restaurant.
     */
    public function store(PlaceTakeawayRequest $request, TakeawayAccess $access, TakeawayPlacer $placer): RedirectResponse
    {
        $draft = $access->draft($request);

        if (! $draft) {
            return redirect()->route('takeaway.cart');
        }

        try {
            $takeaway = $placer->place(
                $draft,
                $request->validated('name'),
                $request->validated('phone'),
                $request->prepaidPickupAt(),
                $request->requestPickupAt(),
                (int) $request->validated('seen_total'),
            );
        } catch (OrderCannotBePlacedException $exception) {
            return redirect()->route('takeaway.cart')->withInput()->with('order_error', $exception->getMessage());
        }

        return redirect()->to($takeaway->url());
    }

    /**
     * Private page of a purchase, for whoever has its link.
     */
    public function show(Takeaway $takeaway, OnlinePayments $payments): View
    {
        abort_unless($takeaway->placed_at !== null, 404);

        if ($payments->isAvailable()) {
            $payments->checkAccount($takeaway);
        }

        $orders = $takeaway->orders()->with('items')->orderBy('id')->get();
        $toPay = $orders->where('status', OrderStatus::AwaitingPayment);

        return view('pages.takeaway', [
            'settings' => SiteContent::get()['settings'],
            'takeaway' => $takeaway,
            'orders' => $orders,
            'debt' => $toPay->sum(fn (Order $order): int => Money::toCents($order->total)),
            'isInTime' => $toPay->every($payments->isInTime(...)),
            'activeCheckout' => $takeaway->onlineCheckouts()->active()->whereNotNull('payment_url')->latest('id')->first(),
        ]);
    }
}
