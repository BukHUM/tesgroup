<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Telescope retention: prune old entries automatically.
// Keep the DB from growing without manual intervention.
Schedule::command('telescope:prune --hours=' . (int) env('TELESCOPE_PRUNE_HOURS', 48))
    ->dailyAt('01:00')
    ->withoutOverlapping();
