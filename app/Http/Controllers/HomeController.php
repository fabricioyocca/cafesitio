<?php

namespace App\Http\Controllers;

use App\Support\DefaultContent;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Show the public home page.
     */
    public function __invoke(): View
    {
        $products = DefaultContent::products();

        return view('pages.home', [
            'settings' => DefaultContent::settings(),
            'sections' => DefaultContent::sections(),
            'products' => $products,
            'categories' => array_values(array_unique(array_column($products, 'category'))),
            'posts' => array_map(
                fn (array $post): array => [...$post, 'published_at' => now()->subDays($post['days_ago'])],
                DefaultContent::posts(),
            ),
            'gallery' => DefaultContent::gallery(),
        ]);
    }
}
