<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    $rows = (new App\Services\Mobile\MobileOpenTransactionListQuery)->fetchHospitalRows();
    echo 'hos SQL OK rows='.count($rows).PHP_EOL;
} catch (Throwable $e) {
    echo 'ERR: '.$e->getMessage().PHP_EOL;
    exit(1);
}
