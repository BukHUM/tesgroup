<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$today = now()->format('Y-m-d');
$trucks = app(\App\Services\Factory\FactoryTruckOperationsService::class)->listActiveTrucks($today, null);

echo "Active trucks today: ".count($trucks)."\n";
foreach ($trucks as $t) {
    echo "  {$t['car_no']} phase={$t['phase_label']} collected={$t['stops_collected']}/{$t['stops_total']} remaining={$t['stops_remaining']}\n";
}
