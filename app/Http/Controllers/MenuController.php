<?php

namespace App\Http\Controllers;

use App\Support\SiteContent;
use Illuminate\Contracts\View\View;

class MenuController extends Controller
{
    /**
     * Show the menu on its own, without the rest of the site.
     */
    public function __invoke(): View
    {
        return view('pages.menu', [...SiteContent::get(), 'table' => null, 'guest' => null, 'cartLines' => collect()]);
    }
}
