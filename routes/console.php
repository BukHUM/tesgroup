<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Telescope retention: prune old entries automatically (เมื่อเปิดใช้ Telescope เท่านั้น).
if (config('telescope.enabled')) {
    Schedule::command('telescope:prune --hours=' . (int) env('TELESCOPE_PRUNE_HOURS', 48))
        ->dailyAt('01:00')
        ->withoutOverlapping();
}

Schedule::command('audit:prune')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('logs:prune')
    ->dailyAt('02:15')
    ->withoutOverlapping();

Schedule::command('feedback:auto-close-resolved')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('notification:prune-delivery-logs')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('logs:auto-feedback-tickets')
    ->everyTenMinutes()
    ->withoutOverlapping();
