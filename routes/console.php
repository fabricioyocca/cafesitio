<?php

use App\Console\Commands\ReviewSite;
use App\Models\Takeaway;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:check-online')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('model:prune', ['--model' => [Takeaway::class]])->daily();

// Every hour, in case the computer is off at night. It only does something once a day.
Schedule::command('copias:crear', ['--diaria'])->hourly()->withoutOverlapping();

Schedule::call(fn () => Cache::put(ReviewSite::HEARTBEAT_KEY, now()->getTimestamp()))->everyMinute()->name('heartbeat');
