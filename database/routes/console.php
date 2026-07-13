<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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

Schedule::command('notification:prune-in-app')
    ->dailyAt('03:15')
    ->withoutOverlapping();

Schedule::command('cache:prune-database')
    ->everySixHours()
    ->withoutOverlapping();

Schedule::command('logs:auto-feedback-tickets')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('hospitals:fill-coordinates-scheduled')
    ->everyMinute()
    ->withoutOverlapping(30);
