<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$userRoutes = DB::table('tb_user_parent_zone as up')
    ->join('tb_parent_zone as p', 'p.id', '=', 'up.parent_zone_id')
    ->selectRaw('up.parent_zone_id, p.parent_zone_name, count(distinct up.user_id) as users')
    ->groupBy('up.parent_zone_id', 'p.parent_zone_name')
    ->orderByDesc('users')
    ->limit(10)
    ->get();
echo "Assigned routes:\n";
foreach ($userRoutes as $r) {
    echo "  {$r->parent_zone_id} {$r->parent_zone_name} users={$r->users}\n";
}

foreach ([132, 131, 30] as $routeId) {
    $tx = DB::table('tb_transaction')->where('route_parent_zone_id', $routeId)->where('inactive', 0)->count();
    $fac = DB::table('tb_transaction')->where('route_parent_zone_id', $routeId)->where('inactive', 0)->selectRaw('factory_id, count(*) c')->groupBy('factory_id')->orderByDesc('c')->first();
    echo "\nroute {$routeId}: txs={$tx} top_factory=".($fac->factory_id ?? 'none')."\n";
}
