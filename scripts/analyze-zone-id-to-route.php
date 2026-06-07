<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

require __DIR__.'/parse-legacy-hospital-sql.php';

use App\Models\Hospital;
use App\Models\ParentZone;

$legacy = parseLegacyHospitalSql(__DIR__.'/../data-log/tb_hospital_202606071317.sql');
$routes = ParentZone::routes()->active()->get();

echo "=== Route codes in system ===\n";
foreach ($routes as $r) {
    echo "  #{$r->id} code=[{$r->parent_zone_code}] name=[{$r->parent_zone_name}]\n";
}

function normalizeLegacyZoneId(?string $zoneId): ?string
{
    $z = trim((string) ($zoneId ?? ''));
    if ($z === '' || strtoupper($z) === 'NULL') {
        return null;
    }

    return $z;
}

function routeCodeFromParentZone(ParentZone $route): string
{
    $code = trim((string) $route->parent_zone_code);
    if (preg_match('/^สาย\s*([0-9]+(?:\.[0-9]+)?)/u', $code, $m)) {
        return $m[1];
    }
    if ($code === 'คลินิก' || str_contains($route->parent_zone_name, 'คลินิก')) {
        return 'คลินิก';
    }

    return $code;
}

$routeByZone = [];
foreach ($routes as $r) {
    $key = routeCodeFromParentZone($r);
    $routeByZone[$key] = $r->id;
}

echo "\n=== zone_id => route mapping ===\n";
$zoneCounts = [];
foreach ($legacy as $row) {
    $z = normalizeLegacyZoneId($row['zone_id']);
    $zoneCounts[$z ?? 'NULL'] = ($zoneCounts[$z ?? 'NULL'] ?? 0) + 1;
}

ksort($zoneCounts);
$mappable = 0;
$unmapped = [];
foreach ($zoneCounts as $zone => $cnt) {
    $routeId = $zone === 'NULL' ? null : ($routeByZone[$zone] ?? null);
    $status = $routeId ? "#{$routeId}" : 'NO ROUTE';
    if ($routeId) {
        $mappable += $cnt;
    } else {
        $unmapped[$zone] = $cnt;
    }
    echo "  zone_id [{$zone}] => {$status} ({$cnt} legacy rows)\n";
}

echo "\nmappable legacy rows: {$mappable} / ".count($legacy)."\n";
echo 'unmapped zones: '.count($unmapped)."\n";

// Cross-check with current hospitals
$legacyByCode = collect($legacy)->filter(fn ($r) => filled($r['hospital_code']))->keyBy('hospital_code');
$wouldUpdate = 0;
$alreadyRoute = 0;
$noZoneInLegacy = 0;
$noRouteMatch = 0;

foreach (Hospital::query()->whereIn('hospital_code', $legacyByCode->keys())->with('parentZone')->cursor() as $h) {
    $leg = $legacyByCode->get($h->hospital_code);
    $zone = normalizeLegacyZoneId($leg['zone_id'] ?? null);
    $targetRouteId = $zone ? ($routeByZone[$zone] ?? null) : null;

    if ($zone === null) {
        $noZoneInLegacy++;

        continue;
    }
    if ($targetRouteId === null) {
        $noRouteMatch++;

        continue;
    }
    if ($h->parentZone?->isRoute() && (int) $h->parent_zone_id === (int) $targetRouteId) {
        $alreadyRoute++;

        continue;
    }
    $wouldUpdate++;
}

echo "\n=== Update simulation (by hospital_code) ===\n";
echo "would assign/change route: {$wouldUpdate}\n";
echo "already correct route: {$alreadyRoute}\n";
echo "legacy zone_id empty: {$noZoneInLegacy}\n";
echo "no matching route in system: {$noRouteMatch}\n";
