<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;

$n = 0;
Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')
    ->whereNotNull('latitude')->where('latitude', '!=', '')
    ->orderBy('id')
    ->each(function ($h) use (&$n) {
        $lat = trim((string) $h->latitude);
        $lng = trim((string) ($h->longitude ?? ''));
        if (is_numeric($lat) && is_numeric($lng)) {
            return;
        }
        if ($n++ >= 10) {
            return false;
        }
        echo "#{$h->id} lat=|{$h->latitude}| lng=|{$h->longitude}|\n";
    });
