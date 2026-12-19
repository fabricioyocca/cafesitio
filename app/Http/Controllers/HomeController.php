<?php

namespace App\Http\Controllers;

use App\Support\SiteContent;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the public home page.
     */
    public function __invoke(): View
    {
        return view('pages.home', SiteContent::get());
    }
}
