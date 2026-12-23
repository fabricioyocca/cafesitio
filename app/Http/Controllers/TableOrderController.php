<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderCannotBePlacedException;
use App\Http\Middleware\EnsureTableGuest;
use App\Models\DiningTable;
use App\Services\OrderPlacer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TableOrderController extends Controller
{
    /**
     * Send the customer's cart to the kitchen.
     */
    public function store(Request $request, DiningTable $table, OrderPlacer $orders): RedirectResponse
    {
        $validated = $request->validate(['seen_total' => ['required', 'integer', 'min:0']]);
        $redirect = redirect()->route('table.cart', ['table' => $table->token]);

        try {
            $order = $orders->place(EnsureTableGuest::guest($request), (int) $validated['seen_total']);
        } catch (OrderCannotBePlacedException $exception) {
            return $redirect->with('order_error', $exception->getMessage());
        }

        return $redirect->with('order_placed', "Recibimos tu pedido {$order->displayNumber()}. Te lo llevamos a la mesa.");
    }
}
