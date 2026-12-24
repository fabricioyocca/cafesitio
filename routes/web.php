<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\TableCallController;
use App\Http\Controllers\TableCartController;
use App\Http\Controllers\TableGuestController;
use App\Http\Controllers\TableMenuController;
use App\Http\Controllers\TableOrderController;
use App\Http\Controllers\TablePaymentController;
use App\Http\Controllers\TableProductController;
use App\Http\Controllers\TakeawayCartController;
use App\Http\Controllers\TakeawayController;
use App\Http\Controllers\TakeawayMenuController;
use App\Http\Controllers\TakeawayPaymentController;
use App\Http\Controllers\TakeawayStartController;
use App\Http\Middleware\EnsureTableGuest;
use App\Http\Middleware\PrivatePage;
use App\Http\Middleware\PrivateTablePage;
use App\Http\Middleware\SetCurrentBranch;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/carta', MenuController::class)->name('menu');

Route::prefix('/mesa/{table:token}')->name('table.')->middleware([PrivateTablePage::class, SetCurrentBranch::class])->group(function (): void {
    Route::get('/', TableMenuController::class)->name('menu');
    Route::post('/ingresar', [TableGuestController::class, 'store'])->name('join');

    Route::middleware(EnsureTableGuest::class)->group(function (): void {
        Route::get('/producto/{product}', [TableProductController::class, 'show'])->name('product');
        Route::post('/producto/{product}', [TableCartController::class, 'store'])->name('cart.store');
        Route::get('/pedido', [TableCartController::class, 'show'])->name('cart');
        Route::post('/pedido', [TableOrderController::class, 'store'])->name('order.store');
        Route::post('/avisar', [TableCallController::class, 'store'])->middleware('throttle:20,1')->name('call');
        Route::post('/pago', [TablePaymentController::class, 'store'])->middleware('throttle:30,1')->name('payment.store');
        Route::get('/pago', [TablePaymentController::class, 'show'])->name('payment.show');
        Route::patch('/pedido/{line}', [TableCartController::class, 'update'])->name('cart.update');
        Route::delete('/pedido/{line}', [TableCartController::class, 'destroy'])->name('cart.destroy');
    });
});

Route::get('/para-llevar', TakeawayStartController::class)->name('takeaway.start');

Route::prefix('/para-llevar/compra/{takeaway:token}')->name('takeaway.')->middleware([PrivatePage::class, SetCurrentBranch::class])->group(function (): void {
    Route::get('/', [TakeawayController::class, 'show'])->name('show');
    Route::post('/pago', [TakeawayPaymentController::class, 'store'])->middleware('throttle:30,1')->name('payment.store');
    Route::get('/pago', [TakeawayPaymentController::class, 'show'])->name('payment.show');
});

Route::prefix('/para-llevar/{branch}')->name('takeaway.')->middleware(SetCurrentBranch::class)->group(function (): void {
    Route::get('/', TakeawayMenuController::class)->name('menu');
    Route::get('/producto/{product}', [TakeawayCartController::class, 'create'])->name('product');
    Route::post('/producto/{product}', [TakeawayCartController::class, 'store'])->middleware('throttle:60,1')->name('cart.store');

    Route::middleware(PrivatePage::class)->group(function (): void {
        Route::get('/pedido', [TakeawayCartController::class, 'show'])->name('cart');
        Route::post('/pedido', [TakeawayController::class, 'store'])->middleware('throttle:10,1')->name('store');
        Route::patch('/pedido/{line}', [TakeawayCartController::class, 'update'])->name('cart.update');
        Route::delete('/pedido/{line}', [TakeawayCartController::class, 'destroy'])->name('cart.destroy');
    });
});

Route::post('/mercadopago/avisos', MercadoPagoWebhookController::class)
    ->middleware('throttle:300,1')
    ->name('mercadopago.webhook');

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
        ? ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Disallow: /pedidos', 'Sitemap: '.route('sitemap')]
        : ['User-agent: *', 'Disallow: /'];

    return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain');
})->name('robots');
