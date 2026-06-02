<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Models\ParentZone;

$west = ParentZone::query()->regions()->where('parent_zone_code', 'WEST')->first();
if (! $west) {
    echo "No WEST region\n";
    exit(0);
}

$total = Hospital::where('parent_zone_id', $west->id)->count();
$active = Hospital::where('parent_zone_id', $west->id)->where('inactive', 0)->count();
$missing = Hospital::whereNull('parent_zone_id')->where('inactive', 0)->count();

echo "WEST id={$west->id} inactive={$west->inactive}\n";
echo "hospitals on WEST: total={$total} active={$active}\n";
echo "active hospitals with no region: {$missing}\n";
