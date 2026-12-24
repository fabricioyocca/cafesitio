<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureTableGuest;
use App\Http\Requests\AddToCartRequest;
use App\Models\DiningTable;
use App\Models\Product;
use App\Services\OnlinePayments;
use App\Services\TableCart;
use App\Support\Money;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TableCartController extends Controller
{
    public function __construct(private TableCart $cart, private OnlinePayments $payments) {}

    /**
     * Show what the customer is about to send and what they already ordered.
     */
    public function show(Request $request, DiningTable $table): View
    {
        $guest = EnsureTableGuest::guest($request);

        if ($this->payments->isAvailable()) {
            $this->payments->checkAccount($guest->session);
        }

        return view('pages.table-cart', [
            'settings' => SiteContent::get()['settings'],
            'table' => $table,
            'guest' => $guest,
            'pendingCalls' => $guest->session->pendingCalls()->get(),
            'hasUnavailableLines' => $this->cart->prune($guest),
            'lines' => $this->cart->lines($guest),
            'orders' => $guest->billableOrders()->with('items')->orderBy('id')->get(),
            'canPayOnline' => $this->payments->isAvailable(),
            'ownDebt' => Money::toCents($guest->unpaidOrders()->sum('total')),
            'tableDebt' => Money::toCents($guest->session->unpaidOrders()->sum('total')),
            'activeCheckout' => $guest->onlineCheckouts()->active()->whereNotNull('payment_url')->latest('id')->first(),
        ]);
    }

    public function store(AddToCartRequest $request, DiningTable $table, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $this->cart->add(
            EnsureTableGuest::guest($request),
            $product,
            $request->integer('quantity'),
            $request->optionIds(),
            $request->validated('note'),
        );

        return redirect()
            ->to(route('table.menu', ['table' => $table->token])."#producto-{$product->id}")
            ->with('table_notice', "Agregamos {$product->name} a tu pedido.");
    }

    public function update(Request $request, DiningTable $table, string $line): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'between:1,'.config('ordering.max_quantity')]]);

        $this->cart->updateQuantity(EnsureTableGuest::guest($request), $line, (int) $validated['quantity']);

        return redirect()->route('table.cart', ['table' => $table->token]);
    }

    public function destroy(Request $request, DiningTable $table, string $line): RedirectResponse
    {
        $this->cart->remove(EnsureTableGuest::guest($request), $line);

        return redirect()->route('table.cart', ['table' => $table->token]);
    }
}
