<?php

namespace App\Providers;

use App\Http\Controllers\BranchChooserController;
use App\Http\Responses\LoginResponse;
use App\Services\Backups\DatabaseDump;
use App\Services\Backups\MysqlDump;
use App\Services\Backups\SqliteDump;
use App\Support\CurrentBranch;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as LoginResponseContract;
use Filament\Http\Controllers\RedirectToTenantController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentBranch::class);
        $this->app->bind(DatabaseDump::class, fn (): DatabaseDump => DB::connection()->getDriverName() === 'sqlite' ? new SqliteDump : new MysqlDump);
        $this->app->bind(RedirectToTenantController::class, BranchChooserController::class);
        $this->app->bind(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
