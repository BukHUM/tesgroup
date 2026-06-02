<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;

$base = Hospital::query()->where('inactive', 0);

echo 'active: '.$base->count().PHP_EOL;
echo 'no region: '.(clone $base)->whereNull('parent_zone_id')->count().PHP_EOL;
echo 'without coords (scope): '.(clone $base)->withoutCoordinates()->count().PHP_EOL;
echo 'no region + without coords: '.(clone $base)->whereNull('parent_zone_id')->withoutCoordinates()->count().PHP_EOL;
echo 'no region + has lat/lng filled: '.(clone $base)->whereNull('parent_zone_id')
    ->whereNotNull('latitude')->where('latitude', '!=', '')
    ->whereNotNull('longitude')->where('longitude', '!=', '')
    ->count().PHP_EOL;
echo 'has region + without coords: '.(clone $base)->whereNotNull('parent_zone_id')->withoutCoordinates()->count().PHP_EOL;

$missing = (clone $base)->whereNull('parent_zone_id')->get(['id', 'latitude', 'longitude']);
$onlyLat = 0;
$onlyLng = 0;
$bothEmpty = 0;
$bothZero = 0;
$bothFilled = 0;
foreach ($missing as $h) {
    $lat = trim((string) ($h->latitude ?? ''));
    $lng = trim((string) ($h->longitude ?? ''));
    $hasLat = $lat !== '';
    $hasLng = $lng !== '';
    if (! $hasLat && ! $hasLng) {
        $bothEmpty++;
    } elseif ($hasLat && $hasLng) {
        if ((float) $lat === 0.0 && (float) $lng === 0.0) {
            $bothZero++;
        } else {
            $bothFilled++;
        }
    } elseif ($hasLat) {
        $onlyLat++;
    } else {
        $onlyLng++;
    }
}
echo "missing region breakdown: bothEmpty={$bothEmpty} onlyLat={$onlyLat} onlyLng={$onlyLng} bothZero={$bothZero} bothFilled={$bothFilled}\n";

$nonNumeric = 0;
foreach ($missing as $h) {
    $lat = trim((string) ($h->latitude ?? ''));
    $lng = trim((string) ($h->longitude ?? ''));
    if ($lat !== '' && $lng !== '' && (! is_numeric($lat) || ! is_numeric($lng))) {
        $nonNumeric++;
    }
}
echo "both fields non-empty but non-numeric: {$nonNumeric}\n";

$numericNonZero = 0;
$geoOk = 0;
$geo = app(\App\Services\ThailandProvinceGeoLookup::class);
foreach ($missing as $h) {
    $lat = trim((string) ($h->latitude ?? ''));
    $lng = trim((string) ($h->longitude ?? ''));
    if ($lat === '' || $lng === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
        continue;
    }
    $la = (float) $lat;
    $ln = (float) $lng;
    if ($la === 0.0 && $ln === 0.0) {
        continue;
    }
    $numericNonZero++;
    if ($geo->provinceAt($la, $ln)) {
        $geoOk++;
    }
}
echo "numeric non-zero coords: {$numericNonZero}, geo maps province: {$geoOk}\n";
