<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Support\HospitalLegacyRouteMapper;

$withZone = Hospital::query()->whereNotNull('zone_id')->where('zone_id', '!=', '')->count();
$total = Hospital::count();
echo "hospitals with zone_id: {$withZone} / {$total}\n\n";

$dist = Hospital::query()
    ->selectRaw('zone_id, count(*) as c')
    ->groupBy('zone_id')
    ->orderBy('zone_id')
    ->get();

$mappable = 0;
foreach ($dist as $row) {
    $routeId = HospitalLegacyRouteMapper::routeIdForZoneId($row->zone_id);
    $status = $routeId ? "#{$routeId}" : '—';
    if ($routeId) {
        $mappable += (int) $row->c;
    }
    echo "  [{$row->zone_id}] => {$status} ({$row->c})\n";
}

echo "\nmappable from current zone_id: {$mappable}\n";
