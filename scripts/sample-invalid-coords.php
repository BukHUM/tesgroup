<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;

$patterns = [];
Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')
    ->whereNotNull('latitude')->where('latitude', '!=', '')
    ->whereNotNull('longitude')->where('longitude', '!=', '')
    ->get(['id', 'latitude', 'longitude'])
    ->each(function ($h) use (&$patterns) {
        $lat = trim((string) $h->latitude);
        $lng = trim((string) $h->longitude);
        if (is_numeric($lat) && is_numeric($lng)) {
            return;
        }
        $key = substr($lat, 0, 20).' | '.substr($lng, 0, 20);
        $patterns[$key] = ($patterns[$key] ?? 0) + 1;
    });

arsort($patterns);
echo "Invalid coord patterns (top 15):\n";
foreach (array_slice($patterns, 0, 15, true) as $k => $c) {
    echo "  [{$k}] x{$c}\n";
}
