<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$userId = (int) ($argv[1] ?? 670411);
$today = now()->format('Y-m-d');

$allToday = DB::table('tb_transaction')
    ->where('inactive', 0)
    ->where('hospital_id', '>', 0)
    ->whereDate('doc_date', $today)
    ->count();

$stats = app(\App\Services\Mobile\MobileHomeCollectionStatsService::class)->statsForUser($userId);
$allOverdue = DB::table('tb_transaction')
    ->where('inactive', 0)
    ->where('hospital_id', '>', 0)
    ->where('doc_date', '<', $today)
    ->whereNull('completed_at')
    ->whereNull('checked_in_at')
    ->whereNull('time_out')
    ->count();

$user = \App\Models\User::query()->with('workRoutes')->find($userId);
$routeIds = $user ? $user->workRouteIds() : [];
$byRoute = 0;
if ($routeIds !== []) {
    $byRoute = DB::table('tb_transaction')
        ->where('inactive', 0)
        ->where('hospital_id', '>', 0)
        ->whereDate('doc_date', $today)
        ->whereIn('route_parent_zone_id', $routeIds)
        ->count();
}

echo json_encode([
    'user_id' => $userId,
    'today' => $today,
    'company_today_total' => $allToday,
    'work_route_ids' => $routeIds,
    'today_by_work_route' => $byRoute,
    'company_overdue' => $allOverdue,
    'scoped_stats' => $stats,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
