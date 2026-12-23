<?php

namespace App\Http\Controllers;

use App\Enums\TakeawayMode;
use App\Http\Requests\AddToCartRequest;
use App\Models\Product;
use App\Models\Takeaway;
use App\Services\OnlinePayments;
use App\Services\PickupSchedule;
use App\Services\TableCart;
use App\Services\TakeawayAccess;
use App\Support\CartLine;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TakeawayCartController extends Controller
{
    public function __construct(private TableCart $cart, private TakeawayAccess $access) {}

    /**
     * Let the customer adjust a product before adding it to their order.
     */
    public function create(Product $product): View
    {
        $this->ensureItIsSold($product);

        return view('pages.takeaway-product', [
            'settings' => SiteContent::get()['settings'],
            'product' => $product->load(['removableIngredients', 'extras']),
        ]);
    }

    public function store(AddToCartRequest $request, Product $product): RedirectResponse
    {
        $this->ensureItIsSold($product);

        $this->cart->add(
            $this->access->draftOrCreate($request),
            $product,
            $request->integer('quantity'),
            $request->optionIds(),
            $request->validated('note'),
        );

        return redirect()
            ->to(route('takeaway.menu')."#producto-{$product->id}")
            ->with('takeaway_notice', "Agregamos {$product->name} a tu pedido.");
    }

    /**
     * Show the cart and ask who picks it up and when.
     */
    public function show(Request $request, PickupSchedule $schedule, OnlinePayments $payments): View
    {
        $draft = $this->access->draft($request) ?? new Takeaway(['cart' => []]);
        $hasUnavailableLines = $draft->exists && $this->cart->prune($draft);

        [$requested, $prepaid] = $this->cart->lines($draft)
            ->partition(fn (CartLine $line): bool => $line->product->takeaway_mode === TakeawayMode::OnRequest);

        return view('pages.takeaway-cart', [
            'settings' => SiteContent::get()['settings'],
            'hasUnavailableLines' => $hasUnavailableLines,
            'requested' => $requested,
            'prepaid' => $prepaid,
            'schedule' => $schedule,
            'isAccepting' => $this->access->isAccepting(),
            'canPayOnline' => $payments->isAvailable(),
        ]);
    }

    public function update(Request $request, string $line): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'between:1,'.config('ordering.max_quantity')]]);
        $draft = $this->access->draft($request);

        if ($draft) {
            $this->cart->updateQuantity($draft, $line, (int) $validated['quantity']);
        }

        return redirect()->route('takeaway.cart');
    }

    public function destroy(Request $request, string $line): RedirectResponse
    {
        $draft = $this->access->draft($request);

        if ($draft) {
            $this->cart->remove($draft, $line);
        }

        return redirect()->route('takeaway.cart');
    }

    private function ensureItIsSold(Product $product): void
    {
        abort_unless($product->is_active && $product->takeaway_mode !== TakeawayMode::Unavailable, 404);
    }
}
