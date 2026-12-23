<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Product;
use App\Support\SiteContent;
use Illuminate\Contracts\View\View;

class TableProductController extends Controller
{
    /**
     * Let the customer adjust a product before adding it to their order.
     */
    public function show(DiningTable $table, Product $product): View
    {
        abort_unless($product->is_active, 404);

        return view('pages.table-product', [
            'settings' => SiteContent::get()['settings'],
            'table' => $table,
            'product' => $product->load(['removableIngredients', 'extras']),
        ]);
    }
}
