<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::where('email', 'pairor@gmail.com')->where('inactive', 0)->first();
if (! $user) {
    echo "pairor not found\n";
    exit(1);
}

$bench = function (string $label, callable $fn): void {
    $start = microtime(true);
    $fn();
    echo $label.': '.round((microtime(true) - $start) * 1000, 2)." ms\n";
};

$bench('find user', fn () => App\Models\User::where('email', 'pairor@gmail.com')->where('inactive', 0)->first());
$bench('canLoginWeb', fn () => $user->canLoginWeb());
$bench('defaultWebHome', fn () => $user->defaultWebHome());

DB::flushQueryLog();
DB::enableQueryLog();
$user->defaultWebHome();
$dashboardBench = function () {
    $c = new App\Http\Controllers\DashboardController;
    $ref = new ReflectionMethod($c, 'calculateDashboardStats');
    $ref->setAccessible(true);
    $ref->invoke($c);
};
$bench('dashboard stats (uncached)', $dashboardBench);
echo 'dashboard queries: '.count(DB::getQueryLog())."\n";

echo 'session.lifetime minutes: '.config('session.lifetime')."\n";
echo 'expire_on_close: '.(config('session.expire_on_close') ? 'yes' : 'no')."\n";
