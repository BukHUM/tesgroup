<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$rows = App\Models\ThailandProvince::query()->active()->orderBy('name_th')->pluck('name_th')->all();
$cfg = array_keys(config('thailand_provinces.province_to_region', []));

echo 'db_active: '.count($rows)."\n";
echo 'config: '.count($cfg)."\n";
echo 'extra_in_db: '.implode(', ', array_diff($rows, $cfg))."\n";
echo 'missing_in_db: '.implode(', ', array_diff($cfg, $rows))."\n";
