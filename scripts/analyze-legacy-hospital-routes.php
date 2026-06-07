<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Models\ParentZone;

echo "=== Current DB ===\n";
$total = Hospital::count();
$withRoute = Hospital::query()->whereHas('parentZone', fn ($q) => $q->whereNotNull('parent_id'))->count();
$withRegion = Hospital::query()->whereHas('parentZone', fn ($q) => $q->whereNull('parent_id'))->count();
$noZone = Hospital::whereNull('parent_zone_id')->count();
echo "hospitals: {$total}\n";
echo "with route: {$withRoute}\n";
echo "with region only: {$withRegion}\n";
echo "no parent_zone_id: {$noZone}\n";
echo "active routes: ".ParentZone::routes()->active()->count()."\n\n";

echo "=== Routes ===\n";
ParentZone::routes()->active()->orderBy('parent_id')->orderBy('parent_zone_code')->get()
    ->each(function ($r) {
        $region = $r->parentZone?->parent_zone_code ?? '?';
        echo "  #{$r->id} {$r->parent_zone_code} {$r->parent_zone_name} (region {$region})\n";
    });

echo "\n=== Parse legacy SQL dump ===\n";
$sqlPath = __DIR__.'/../data-log/tb_hospital_202606071317.sql';
if (! is_file($sqlPath)) {
    echo "SQL file not found\n";
    exit(1);
}

require __DIR__.'/parse-legacy-hospital-sql.php';
$legacy = parseLegacyHospitalSql($sqlPath);

echo 'legacy rows parsed: '.count($legacy)."\n";

$parentZoneDist = [];
foreach ($legacy as $r) {
    $k = $r['legacy_parent_zone_id'] ?? 'NULL';
    $parentZoneDist[$k] = ($parentZoneDist[$k] ?? 0) + 1;
}
arsort($parentZoneDist);
echo "legacy parent_zone_id distribution (top 20):\n";
$i = 0;
foreach ($parentZoneDist as $k => $c) {
    echo "  {$k}: {$c}\n";
    if (++$i >= 20) {
        break;
    }
}

$zoneDist = [];
foreach ($legacy as $r) {
    $k = $r['zone_id'] ?? 'NULL';
    $zoneDist[$k] = ($zoneDist[$k] ?? 0) + 1;
}
ksort($zoneDist);
echo "\nlegacy zone_id distribution:\n";
foreach ($zoneDist as $k => $c) {
    echo "  {$k}: {$c}\n";
}

// Match current hospitals by code
$codes = collect($legacy)->pluck('hospital_code')->filter()->unique()->values();
$current = Hospital::query()->whereIn('hospital_code', $codes)->get(['id', 'hospital_code', 'hospital_name', 'zone_id', 'parent_zone_id', 'old_hospital_id']);
echo "\nmatched by hospital_code: {$current->count()} / ".count($legacy)."\n";

$legacyByCode = collect($legacy)->keyBy('hospital_code');
$routeMatch = 0;
$regionOnly = 0;
$mismatch = 0;
$noCurrentZone = 0;

foreach ($current as $h) {
    $pz = $h->parentZone;
    if (! $pz) {
        $noCurrentZone++;

        continue;
    }
    if ($pz->isRoute()) {
        $routeMatch++;
    } else {
        $regionOnly++;
    }
}

echo "current matched with route: {$routeMatch}\n";
echo "current matched region only: {$regionOnly}\n";
echo "current matched no zone: {$noCurrentZone}\n";

// Check if legacy parent_zone_id numeric values match current parent_zone ids
$numericLegacy = collect($legacy)
    ->pluck('legacy_parent_zone_id')
    ->filter(fn ($v) => $v !== null && is_numeric(trim((string) $v)))
    ->map(fn ($v) => (int) trim((string) $v))
    ->unique()
    ->values();

echo "\nlegacy numeric parent_zone_id values: ".$numericLegacy->implode(', ')."\n";
foreach ($numericLegacy as $lid) {
    $pz = ParentZone::find($lid);
    if ($pz) {
        $kind = $pz->parent_id ? 'route' : 'region';
        echo "  legacy id {$lid} => current #{$pz->id} {$pz->parent_zone_code} {$pz->parent_zone_name} ({$kind})\n";
    } else {
        echo "  legacy id {$lid} => NOT FOUND in current tb_parent_zone\n";
    }
}
