<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$out = [];

$out['users'] = DB::table('tb_user')
    ->where('inactive', 0)
    ->whereNotNull('qrcode')
    ->where('qrcode', '!=', '')
    ->select('id', 'uname', 'full_name', 'qrcode', 'mobile_device_id', 'mobile_login_mode')
    ->orderBy('id')
    ->limit(12)
    ->get();

$out['cars'] = DB::table('tb_car')
    ->where('inactive', 0)
    ->whereNotNull('qrcode')
    ->where('qrcode', '!=', '')
    ->select('id', 'car_no', 'qrcode')
    ->limit(8)
    ->get();

$out['tanks'] = DB::table('tb_tank_qrcde')
    ->where('inactive', 0)
    ->orderBy('id')
    ->limit(10)
    ->select('id', 'qrcode', 'tank_code', 'tank_weight', 'hospital_id')
    ->get();

$out['open_transactions'] = DB::table('tb_transaction as t')
    ->join('tb_hospital as h', 'h.id', '=', 't.hospital_id')
    ->where('t.inactive', 0)
    ->whereNull('t.completed_at')
    ->whereDate('t.doc_date', '<=', now()->toDateString())
    ->select('t.id', 't.ref_no', 't.doc_date', 'h.hospital_name', 't.driver_id', 't.factory_id', 't.car_id')
    ->orderByDesc('t.doc_date')
    ->limit(5)
    ->get();

$out['factories'] = DB::table('tb_factory')
    ->where('inactive', 0)
    ->select('id', 'full_name')
    ->limit(5)
    ->get();

$driverId = (int) ($out['open_transactions'][0]->driver_id ?? 590389);
$out['recommended_driver'] = DB::table('tb_user')->where('id', $driverId)->first([
    'id', 'uname', 'full_name', 'qrcode', 'mobile_device_id', 'mobile_login_mode',
]);
$carId = (int) ($out['open_transactions'][0]->car_id ?? 0);
if ($carId > 0) {
    $out['recommended_car'] = DB::table('tb_car')->where('id', $carId)->first(['id', 'car_no', 'qrcode']);
}

$out['exported_at'] = now()->toIso8601String();

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
