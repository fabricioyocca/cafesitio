<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class TakeawayStartController extends Controller
{
    /**
     * Ask where the order will be picked up. With only one branch there is nothing to choose.
     */
    public function __invoke(): View|RedirectResponse
    {
        $branches = Branch::query()->public()->get();

        if ($branches->count() === 1) {
            return redirect()->route('takeaway.menu', ['branch' => $branches->first()->slug]);
        }

        return view('pages.takeaway-start', ['settings' => SiteContent::get()['settings'], 'branches' => $branches]);
    }
}
