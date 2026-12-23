<?php

namespace App\Http\Controllers;

use App\Services\TableCart;
use App\Services\TakeawayAccess;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TakeawayMenuController extends Controller
{
    /**
     * Show what can be ordered to take away.
     */
    public function __invoke(Request $request, TakeawayAccess $access, TableCart $cart): View
    {
        $draft = $access->draft($request);

        return view('pages.takeaway-menu', [
            ...SiteContent::get(),
            'isAccepting' => $access->isAccepting(),
            'cartLines' => $draft ? $cart->lines($draft) : collect(),
        ]);
    }
}
