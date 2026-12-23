<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\TableMenuController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/carta', MenuController::class)->name('menu');

Route::get('/mesa/{table:token}', TableMenuController::class)->name('table.menu');

Route::post('/newsletter', [NewsletterSubscriptionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('newsletter.store');

Route::get('/sitemap.xml', function () {
    return response()
        ->view('sitemap', ['lastModified' => now()->startOfDay()])
        ->header('Content-Type', 'application/xml');
})->name('sitemap');

Route::get('/robots.txt', function () {
    $lines = app()->isProduction()
        ? ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Sitemap: '.route('sitemap')]
        : ['User-agent: *', 'Disallow: /'];

    return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
})->name('robots');
