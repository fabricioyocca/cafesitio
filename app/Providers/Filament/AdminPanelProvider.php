<?php

namespace App\Providers\Filament;

use App\Http\Controllers\BackupDownloadController;
use App\Http\Controllers\QrPrintController;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('MANINA · Panel')
            ->brandLogo(asset('assets/images/manina/web/logo-ink.webp'))
            ->darkModeBrandLogo(asset('assets/images/manina/web/logo-paper.webp'))
            ->brandLogoHeight('1.6rem')
            ->favicon(asset('favicon-32.png'))
            ->colors([
                'primary' => Color::hex('#8a7356'),
                'gray' => Color::Stone,
            ])
            ->font('Instrument Sans')
            ->navigationGroups(['Contenido', 'Carta', 'Restaurante', 'Comunidad', 'Configuración'])
            ->navigationItems([
                NavigationItem::make('Panel de pedidos')
                    ->url(fn (): string => route('filament.pedidos.pages.orders-board'))
                    ->icon(Heroicon::OutlinedFire)
                    ->group('Restaurante')
                    ->sort(1),
                NavigationItem::make('Ver el sitio')
                    ->url(fn (): string => route('home'), shouldOpenInNewTab: true)
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->sort(100),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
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
            ])
            ->authenticatedRoutes(function (): void {
                Route::get('/qr/mesas', [QrPrintController::class, 'tables'])->name('qr.tables');
                Route::get('/qr/mesas/{table}', [QrPrintController::class, 'table'])->name('qr.table');
                Route::get('/copias/{name}', BackupDownloadController::class)->name('backups.download');
                Route::get('/qr/carta', [QrPrintController::class, 'menu'])->name('qr.menu');
            });
    }
}
