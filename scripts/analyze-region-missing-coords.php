<?php

/**
 * สรุปเหตุผลที่โรงพยาบาลยังไม่มี parent_zone_id (ภูมิภาค)
 * รัน: php scripts/analyze-region-missing-coords.php
 */

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Services\HospitalRegionAssignerService;
use App\Services\ThailandProvinceGeoLookup;

$geo = app(ThailandProvinceGeoLookup::class);
$assigner = app(HospitalRegionAssignerService::class);

$emptyCoords = 0;
$zeroCoords = 0;
$invalidCoords = 0;
$outOfBounds = 0;
$geoMiss = 0;
$geoHit = 0;
$textHit = 0;

Hospital::query()
    ->where('inactive', 0)
    ->whereNull('parent_zone_id')
    ->orderBy('id')
    ->each(function (Hospital $h) use ($geo, $assigner, &$emptyCoords, &$zeroCoords, &$invalidCoords, &$outOfBounds, &$geoMiss, &$geoHit, &$textHit) {
        $latStr = trim((string) ($h->latitude ?? ''));
        $lngStr = trim((string) ($h->longitude ?? ''));

        if ($latStr === '' || $lngStr === '') {
            $emptyCoords++;

            return;
        }

        if (! is_numeric($latStr) || ! is_numeric($lngStr)) {
            $invalidCoords++;

            return;
        }

        $lat = (float) $latStr;
        $lng = (float) $lngStr;

        if ($lat === 0.0 && $lng === 0.0) {
            $zeroCoords++;

            return;
        }

        $fromText = $assigner->resolveFromText(trim(implode("\n", array_filter([
            (string) $h->hospital_name,
            (string) $h->note,
            (string) $h->zone_id,
        ]))));
        if ($fromText) {
            $textHit++;

            return;
        }

        $bounds = config('thailand_provinces.geo_bounds');
        $inBounds = $lat >= (float) $bounds['min_lat'] && $lat <= (float) $bounds['max_lat']
            && $lng >= (float) $bounds['min_lng'] && $lng <= (float) $bounds['max_lng'];
        if (! $inBounds) {
            $outOfBounds++;

            return;
        }

        if ($geo->provinceAt($lat, $lng)) {
            $geoHit++;
        } else {
            $geoMiss++;
        }
    });

$total = Hospital::query()->where('inactive', 0)->whereNull('parent_zone_id')->count();
$systemNoCoords = Hospital::query()->where('inactive', 0)->withoutCoordinates()->count();

echo "=== เปรียบเทียบตัวเลข ===\n";
echo "โรงใช้งาน ยังไม่มีภูมิภาค (parent_zone_id ว่าง): {$total}\n";
echo "โรงใช้งาน ยังไม่มีพิกัด (ช่อง lat/lng ว่าง): {$systemNoCoords}\n";
echo "  → คนละเรื่อง: มีค่าในช่องพิกัด ≠ ระบุภูมิภาคได้\n\n";

echo "=== แยก {$total} แห่งที่ยังไม่มีภูมิภาค ===\n";
echo "  ช่องพิกัดว่าง: {$emptyCoords}\n";
echo "  พิกัด 0,0 (มีค่าแต่ใช้ไม่ได้): {$zeroCoords}\n";
echo "  พิกัดไม่ใช่ตัวเลข: {$invalidCoords}\n";
echo "  พิกัดนอกกรอบไทย: {$outOfBounds}\n";
echo "  จับจังหวัดจากชื่อ/หมายเหตุ/zone ได้: {$textHit}\n";
echo "  พิกัดตัวเลขถูกต้อง แต่แมปเขตจังหวัดไม่เจอ: {$geoMiss}\n";
echo "  แมปเขตจังหวัดได้ (Dry run จะบันทึกได้): {$geoHit}\n";
echo '  รวมที่สคริปต์ระบุภาคได้ทันที: '.($textHit + $geoHit)."\n";
