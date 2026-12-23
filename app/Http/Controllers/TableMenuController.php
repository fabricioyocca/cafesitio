<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Support\SiteContent;
use Illuminate\Http\Response;

class TableMenuController extends Controller
{
    /**
     * Show the menu for the table identified by the scanned QR code. The token in
     * the URL is kept away from search engines, shared caches and other sites.
     */
    public function __invoke(DiningTable $table): Response
    {
        abort_unless($table->is_active, 404);

        return response()
            ->view('pages.menu', [...SiteContent::get(), 'table' => $table])
            ->withHeaders([
                'X-Robots-Tag' => 'noindex, nofollow',
                'Referrer-Policy' => 'same-origin',
                'Cache-Control' => 'no-store, private',
            ]);
    }
}
