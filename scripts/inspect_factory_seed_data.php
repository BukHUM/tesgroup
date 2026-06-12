<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$routeId = 30;

$carsAll = DB::table('tb_transaction as t')
    ->join('tb_car as c', 'c.id', '=', 't.car_id')
    ->where('t.route_parent_zone_id', $routeId)
    ->where('t.inactive', 0)
    ->where('c.car_no', '!=', 'N/A-SYSTEM')
    ->select('c.id', 'c.car_no', DB::raw('count(*) as n'))
    ->groupBy('c.id', 'c.car_no')
    ->orderByDesc('n')
    ->limit(8)
    ->get();
echo "Cars route {$routeId} (any factory):\n";
foreach ($carsAll as $c) {
    echo "  {$c->id} {$c->car_no} n={$c->n}\n";
}

$factories = DB::table('tb_transaction')
    ->where('route_parent_zone_id', $routeId)
    ->where('inactive', 0)
    ->select('factory_id', DB::raw('count(*) as n'))
    ->groupBy('factory_id')
    ->orderByDesc('n')
    ->get();
echo "\nFactories on route {$routeId}:\n";
foreach ($factories as $f) {
    $name = DB::table('tb_factory')->where('id', $f->factory_id)->value('full_name');
    echo "  {$f->factory_id} {$name} n={$f->n}\n";
}

$factoryId = (int) ($factories->first()->factory_id ?? 5);

$cars = DB::table('tb_transaction as t')
    ->join('tb_car as c', 'c.id', '=', 't.car_id')
    ->where('t.route_parent_zone_id', $routeId)
    ->where('t.factory_id', $factoryId)
    ->where('t.inactive', 0)
    ->where('c.car_no', '!=', 'N/A-SYSTEM')
    ->select('c.id', 'c.car_no', DB::raw('count(*) as n'))
    ->groupBy('c.id', 'c.car_no')
    ->orderByDesc('n')
    ->limit(8)
    ->get();
echo "Cars route {$routeId} factory {$factoryId}:\n";
foreach ($cars as $c) {
    echo "  {$c->id} {$c->car_no} n={$c->n}\n";
}

$hos = DB::table('tb_transaction as t')
    ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
    ->where('t.route_parent_zone_id', $routeId)
    ->where('t.factory_id', $factoryId)
    ->where('t.inactive', 0)
    ->select('h.id', 'h.hospital_name', DB::raw('count(*) as n'))
    ->groupBy('h.id', 'h.hospital_name')
    ->orderByDesc('n')
    ->limit(8)
    ->get();
echo "\nHospitals:\n";
foreach ($hos as $h) {
    echo "  {$h->id} {$h->hospital_name}\n";
}

$sample = DB::table('tb_transaction')
    ->where('route_parent_zone_id', $routeId)
    ->where('factory_id', $factoryId)
    ->where('inactive', 0)
    ->orderByDesc('id')
    ->first();
echo "\nSample tx id={$sample->id} car={$sample->car_id} driver={$sample->driver_id} waste={$sample->waste_type_id}\n";
$carNo = DB::table('tb_car')->where('id', $sample->car_id)->value('car_no');
echo "Sample car_no={$carNo}\n";

$carsF5 = DB::table('tb_transaction as t')
    ->join('tb_car as c', 'c.id', '=', 't.car_id')
    ->where('t.factory_id', $factoryId)
    ->where('t.inactive', 0)
    ->where('c.inactive', 0)
    ->where('c.car_no', '!=', 'N/A-SYSTEM')
    ->select('c.id', 'c.car_no', DB::raw('count(*) as n'))
    ->groupBy('c.id', 'c.car_no')
    ->orderByDesc('n')
    ->limit(10)
    ->get();
echo "\nTop cars factory 5:\n";
foreach ($carsF5 as $c) {
    echo "  {$c->id} {$c->car_no} n={$c->n}\n";
}

$dtl = DB::table('tb_transaction_dtl')->where('transaction_id', $sample->id)->where('inactive', 0)->limit(2)->get();
foreach ($dtl as $d) {
    echo "Dtl: tank={$d->tank_weight} waste={$d->waste_weight} type={$d->waste_type_id}\n";
}
