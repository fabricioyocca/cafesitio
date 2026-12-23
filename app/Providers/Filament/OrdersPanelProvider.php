<?php

namespace App\Providers\Filament;

use App\Http\Controllers\PaymentTicketController;
use App\Models\Payment;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel used during service by the kitchen, the waiters and the cashier.
 */
class OrdersPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('pedidos')
            ->path('pedidos')
            ->login()
            ->brandName('MANINA · Pedidos')
            ->brandLogo(asset('assets/images/manina/web/logo-ink.webp'))
            ->darkModeBrandLogo(asset('assets/images/manina/web/logo-paper.webp'))
            ->brandLogoHeight('1.6rem')
            ->favicon(asset('favicon-32.png'))
            ->colors([
                'primary' => Color::hex('#8a7356'),
                'gray' => Color::Stone,
            ])
            ->font('Instrument Sans')
            ->topNavigation()
            ->maxContentWidth(Width::Full)
            ->navigationItems([
                NavigationItem::make('Administración')
                    ->url(fn (): string => route('filament.admin.pages.dashboard'))
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->visible(fn (): bool => auth()->user()->is_admin)
                    ->sort(100),
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('/cobros/{payment}/ticket', PaymentTicketController::class)
                    ->can('viewAny', Payment::class)
                    ->name('payments.ticket');
            })
            ->discoverPages(in: app_path('Filament/Orders/Pages'), for: 'App\Filament\Orders\Pages')
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render("@vite('resources/css/orders-panel.css')"))
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
