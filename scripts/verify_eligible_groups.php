<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$groups = app(\App\Services\Factory\FactoryVisitService::class)
    ->findEligibleGrouped(5, now()->format('Y-m-d'), null);

echo "Eligible groups factory 5:\n";
foreach ($groups as $g) {
    echo "  {$g['car_no']} ({$g['transaction_count']} txs)\n";
}
