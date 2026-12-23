<?php

use App\Models\Takeaway;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:check-online')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('model:prune', ['--model' => [Takeaway::class]])->daily();
