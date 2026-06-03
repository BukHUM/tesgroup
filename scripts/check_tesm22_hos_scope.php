<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$uname = $argv[1] ?? 'tesm22';
$user = \App\Models\User::query()
    ->where('uname', $uname)
    ->orWhere('user_code', $uname)
    ->first();

if ($user === null) {
    echo "user not found: {$uname}\n";
    exit(1);
}

$user->load('workRoutes', 'roles');
$listQ = app(\App\Services\Mobile\MobileOpenTransactionListQuery::class);
$rows = $listQ->fetchHospitalRows();
$scoped = $listQ->filterRowsForEmployee($rows, $user);
$today = now()->format('Y-m-d');

$scheduled = [];
foreach ($scoped as $row) {
    $doc = date('Y-m-d', strtotime((string) $row->doc_date));
    if ($doc < $today) {
        $scheduled[] = [
            'id' => (int) $row->id,
            'ref_no' => $row->ref_no ?? null,
            'doc_date' => $doc,
            'hospital' => $row->hospital_name ?? null,
        ];
    }
}

$personnelOnly = \Illuminate\Support\Facades\DB::table('tb_transaction as a')
    ->where('a.inactive', 0)
    ->whereNull('a.completed_at')
    ->where('a.hospital_id', '>', 0)
    ->where(function ($q) use ($user) {
        $uid = (int) $user->id;
        $q->where('a.driver_id', $uid);
        for ($seq = 1; $seq <= 5; $seq++) {
            $col = 'worker_id'.$seq;
            if (\Illuminate\Support\Facades\Schema::hasColumn('tb_transaction', $col)) {
                $q->orWhere("a.{$col}", $uid);
            }
        }
    })
    ->whereDate('a.doc_date', '<=', $today)
    ->count();

echo json_encode([
    'user_id' => (int) $user->id,
    'uname' => $user->uname,
    'roles' => $user->roles->pluck('name')->values()->all(),
    'is_admin' => $user->isAdmin(),
    'bypass_scope' => $user->bypassesMobileEmployeeScope(),
    'work_route_ids' => $user->workRouteIds(),
    'work_route_names' => $user->workRoutes->pluck('name')->values()->all(),
    'sql_fetch_count' => count($rows),
    'after_employee_scope' => count($scoped),
    'personnel_only_open_count' => $personnelOnly,
    'scheduled_in_list' => count($scheduled),
    'scheduled_sample' => array_slice($scheduled, 0, 8),
    'stats' => app(\App\Services\Mobile\MobileHomeCollectionStatsService::class)
        ->statsForUser((int) $user->id),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
