<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$codes = ['TESM563', 'TESM570', 'TESM572', 'TESM574', 'TESM580'];

echo "=== Lookup by user_code ===\n";
foreach ($codes as $code) {
    $u = DB::table('tb_user')->where('user_code', $code)->first(['id', 'uname', 'user_code', 'user_level', 'old_uid']);
    if ($u === null) {
        echo "{$code}: NOT IN DB\n";
        continue;
    }
    $routes = DB::table('tb_user_parent_zone')->where('user_id', $u->id)->pluck('parent_zone_id')->all();
    $txCount = 0;
    if (Schema::hasTable('tb_transaction_worker')) {
        $txCount = (int) DB::table('tb_transaction_worker')->where('user_id', $u->id)->where('inactive', 0)->count();
    }
    echo sprintf(
        "%s: id=%d uname=%s level=%s old_uid=%s routes=[%s] tx_worker_rows=%d\n",
        $code,
        $u->id,
        $u->uname,
        $u->user_level,
        $u->old_uid ?? '—',
        implode(',', $routes) ?: '—',
        $txCount,
    );
}

echo "\n=== Transaction worker user_id orphan check ===\n";
if (Schema::hasTable('tb_transaction_worker')) {
    $orphan = DB::table('tb_transaction_worker as tw')
        ->leftJoin('tb_user as u', 'u.id', '=', 'tw.user_id')
        ->where('tw.inactive', 0)
        ->whereNull('u.id')
        ->distinct()
        ->count('tw.user_id');
    $total = (int) DB::table('tb_transaction_worker')->where('inactive', 0)->count();
    $matched = (int) DB::table('tb_transaction_worker as tw')
        ->join('tb_user as u', 'u.id', '=', 'tw.user_id')
        ->where('tw.inactive', 0)
        ->whereIn('u.user_level', ['101', '501', '201', '601'])
        ->count();
    echo "tx_worker rows: {$total}\n";
    echo "orphan user_id (no tb_user): {$orphan}\n";
    echo "rows linked to target dept users: {$matched}\n";

    $topOrphans = DB::table('tb_transaction_worker as tw')
        ->leftJoin('tb_user as u', 'u.id', '=', 'tw.user_id')
        ->where('tw.inactive', 0)
        ->whereNull('u.id')
        ->selectRaw('tw.user_id, COUNT(*) as cnt')
        ->groupBy('tw.user_id')
        ->orderByDesc('cnt')
        ->limit(5)
        ->get();
    if ($topOrphans->isNotEmpty()) {
        echo "top orphan legacy user_ids: ";
        foreach ($topOrphans as $row) {
            echo "{$row->user_id}({$row->cnt}) ";
        }
        echo "\n";
    }
}

echo "\n=== CSV match strategy sample ===\n";
$csv = base_path('data-log/tb_user_202606141600.csv');
$csvByCode = [];
$csvByUname = [];
$csvById = [];
if (is_file($csv) && ($f = fopen($csv, 'r')) !== false) {
    $h = fgetcsv($f);
    while (($r = fgetcsv($f)) !== false) {
        $row = array_combine($h, $r);
        $csvById[(int) $row['id']] = $row;
        $uname = strtolower(trim((string) ($row['uname'] ?? '')));
        if ($uname !== '') {
            $csvByUname[$uname] = $row;
        }
        $uc = strtoupper(trim((string) ($row['user_code'] ?? '')));
        if ($uc !== '') {
            $csvByCode[$uc] = $row;
        }
    }
    fclose($f);
}
foreach ($codes as $code) {
    $inCsv = isset($csvByCode[$code]) ? 'user_code' : '—';
    $u = DB::table('tb_user')->where('user_code', $code)->first(['id', 'uname']);
    $viaId = '—';
    $viaUname = '—';
    if ($u !== null) {
        if (isset($csvById[(int) $u->id])) {
            $viaId = 'id='.$u->id;
        }
        $unameKey = strtolower(trim((string) $u->uname));
        if (isset($csvByUname[$unameKey])) {
            $viaUname = 'uname='.$u->uname.'→csv_id='.$csvByUname[$unameKey]['id'];
        }
    }
    echo "{$code}: in_csv_by_user_code={$inCsv} | level_sync_via_id={$viaId} | level_sync_via_uname={$viaUname}\n";
}

echo "\n=== Users with target dept but zero routes ===\n";
$noRoutes = DB::table('tb_user as u')
    ->leftJoin('tb_user_parent_zone as upz', 'upz.user_id', '=', 'u.id')
    ->where('u.inactive', 0)
    ->whereIn('u.user_level', ['101', '501', '201', '601'])
    ->groupBy('u.id', 'u.user_code', 'u.uname', 'u.user_level', 'u.full_name')
    ->havingRaw('COUNT(upz.parent_zone_id) = 0')
    ->selectRaw('u.id, u.user_code, u.uname, u.user_level, u.full_name')
    ->orderBy('u.user_level')
    ->orderBy('u.user_code')
    ->limit(15)
    ->get();
echo 'count sample (max 15): '.$noRoutes->count()."\n";
foreach ($noRoutes as $u) {
    echo sprintf("%d %s %s level=%s\n", $u->id, $u->user_code ?? '—', mb_strimwidth($u->full_name ?? '', 0, 30, '…'), $u->user_level);
}
