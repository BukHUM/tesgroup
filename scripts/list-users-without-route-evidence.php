<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\LegacyUserLevelSyncService;
use App\Services\LegacyUserParentZoneSyncService;
use Illuminate\Support\Facades\DB;

$service = app(LegacyUserParentZoneSyncService::class);
$plan = $service->buildPlan();

$ref = new ReflectionClass($service);
$invoke = function (string $method, array $args = []) use ($ref, $service) {
    $m = $ref->getMethod($method);
    $m->setAccessible(true);

    return $m->invoke($service, ...$args);
};

$invoke('warmRouteCaches');
$weightsByUser = [];
$collectContract = $ref->getMethod('collectContractWeights');
$collectContract->setAccessible(true);
$collectContract->invokeArgs($service, [&$weightsByUser]);
$collectTx = $ref->getMethod('collectTransactionWeights');
$collectTx->setAccessible(true);
$collectTx->invokeArgs($service, [&$weightsByUser]);
$collectFv = $ref->getMethod('collectFactoryVisitWeights');
$collectFv->setAccessible(true);
$collectFv->invokeArgs($service, [&$weightsByUser]);

$allTarget = $invoke('targetUserIds', [false, null]);
$depNames = LegacyUserLevelSyncService::KNOWN_DEPARTMENTS;

$noEvidence = [];

foreach ($allTarget as $userId) {
    $userWeights = $weightsByUser[$userId] ?? [];
    $deptIds = $invoke('departmentIdsForUser', [$userId]);
    $proposed = $invoke('selectRouteIds', [$userWeights, $deptIds]);

    if ($proposed !== []) {
        continue;
    }

    $u = DB::table('tb_user')->where('id', $userId)->first(['id', 'uname', 'full_name', 'user_level', 'inactive']);
    if ($u === null) {
        continue;
    }

    $routes = DB::table('tb_user_parent_zone')->where('user_id', $userId)->pluck('parent_zone_id')->all();
    $level = (string) ($u->user_level ?? '');
    $noEvidence[] = [
        'user_id' => (int) $u->id,
        'uname' => (string) $u->uname,
        'full_name' => (string) $u->full_name,
        'user_level' => $level,
        'position' => $depNames[$level] ?? $level,
        'current_routes' => $routes === [] ? '—' : implode(', ', $routes),
    ];
}

usort($noEvidence, fn (array $a, array $b) => [$a['user_level'], $a['uname']] <=> [$b['user_level'], $b['uname']]);

$byLevel = [];
foreach ($noEvidence as $row) {
    $key = $row['user_level'].' '.$row['position'];
    $byLevel[$key] = ($byLevel[$key] ?? 0) + 1;
}

echo '=== ไม่พบหลักฐานสายงาน (ไม่มีประวัติ transaction/สัญญา) ==='.PHP_EOL;
echo 'จำนวน: '.count($noEvidence).' (service รายงาน skipped_no_evidence='.$plan['skipped_no_evidence'].')'.PHP_EOL.PHP_EOL;

echo '--- สรุปตามตำแหน่ง ---'.PHP_EOL;
foreach ($byLevel as $label => $count) {
    echo $count.' คน — '.$label.PHP_EOL;
}
echo PHP_EOL;

echo '--- รายชื่อ ---'.PHP_EOL;
printf("%-8s %-12s %-36s %-6s %-28s %s\n", 'user_id', 'uname', 'ชื่อ', 'รหัส', 'ตำแหน่ง', 'สายปัจจุบันในระบบ');
foreach ($noEvidence as $row) {
    printf(
        "%-8d %-12s %-36s %-6s %-28s %s\n",
        $row['user_id'],
        mb_strimwidth($row['uname'], 0, 12, '…'),
        mb_strimwidth($row['full_name'], 0, 36, '…'),
        $row['user_level'],
        mb_strimwidth($row['position'], 0, 28, '…'),
        $row['current_routes'],
    );
}
