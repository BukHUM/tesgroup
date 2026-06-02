<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Models\ParentZone;

$regions = ParentZone::query()->regions()->active()->get()->keyBy('id');

$withRegion = Hospital::query()
    ->where('inactive', 0)
    ->whereNotNull('parent_zone_id')
    ->with('parentZone')
    ->get(['id', 'zone_id', 'parent_zone_id']);

$map = [];
foreach ($withRegion as $h) {
    $z = trim((string) ($h->zone_id ?? ''));
    if ($z === '') {
        continue;
    }
    $pz = $h->parentZone;
    if (! $pz) {
        continue;
    }
    $code = $pz->isRoute() ? ($pz->parentZone?->parent_zone_code ?? '?') : $pz->parent_zone_code;
    $map[$z][$code] = ($map[$z][$code] ?? 0) + 1;
}

uksort($map, fn ($a, $b) => strcmp($a, $b));

echo "zone_id => region_code (from hospitals WITH parent_zone_id)\n";
foreach ($map as $zone => $codes) {
    arsort($codes);
    $top = array_key_first($codes);
    $cnt = $codes[$top];
    $total = array_sum($codes);
    $mixed = count($codes) > 1 ? ' MIXED '.json_encode($codes, JSON_UNESCAPED_UNICODE) : '';
    echo "  {$zone} => {$top} ({$cnt}/{$total}){$mixed}\n";
}

// sample invalid coords
echo "\nSample invalid coords:\n";
Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')
    ->whereNotNull('latitude')->where('latitude', '!=', '')
    ->limit(5)->get(['id', 'latitude', 'longitude'])
    ->each(function ($h) {
        if (! is_numeric(trim((string) $h->latitude)) || ! is_numeric(trim((string) $h->longitude))) {
            echo "  #{$h->id} lat=[{$h->latitude}] lng=[{$h->longitude}]\n";
        }
    });
