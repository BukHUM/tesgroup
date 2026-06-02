<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Hospital;
use App\Services\HospitalRegionAssignerService;

$assigner = app(HospitalRegionAssignerService::class);

Hospital::query()
    ->where('inactive', 0)
    ->whereNull('parent_zone_id')
    ->orderBy('id')
    ->each(function (Hospital $h) use ($assigner) {
        if ($assigner->resolve($h) !== null) {
            return;
        }

        echo implode(' | ', [
            $h->id,
            $h->hospital_code ?? '—',
            $h->hospital_name,
            'zone='.($h->zone_id ?? ''),
            'lat='.($h->latitude ?? ''),
            'lng='.($h->longitude ?? ''),
        ]).PHP_EOL;
    });
