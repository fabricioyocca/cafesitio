<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Services\TableAccess;
use App\Services\TableCart;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TableMenuController extends Controller
{
    /**
     * Show the menu for the table identified by the scanned QR code. Anyone can read
     * it, but only customers who joined with the code can order.
     */
    public function __invoke(Request $request, DiningTable $table, TableAccess $access, TableCart $cart): View
    {
        $guest = $access->guest($request, $table);

        return view('pages.menu', [
            ...SiteContent::get(),
            'table' => $table,
            'guest' => $guest,
            'pendingCalls' => $guest?->session->pendingCalls()->get() ?? collect(),
            'cartLines' => $guest ? $cart->lines($guest) : collect(),
        ]);
    }
}
