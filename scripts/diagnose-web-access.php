<?php

/**
 * ตรวจสอบสิทธิ์เข้าเว็บหลัง deploy/migrate — รันบน staging:
 * php scripts/diagnose-web-access.php [username_or_email]
 */

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Services\Dashboard\DashboardAccessResolver;
use Illuminate\Support\Facades\Schema;

$lookup = $argv[1] ?? null;

echo "=== Environment ===\n";
echo 'APP_ENV: '.config('app.env')."\n";
echo 'APP_URL: '.config('app.url')."\n\n";

echo "=== Schema ===\n";
foreach (['tb_dashboards', 'tb_role_dashboard', 'tb_roles', 'tb_user_roles'] as $table) {
    echo "  {$table}: ".(Schema::hasTable($table) ? 'OK' : 'MISSING')."\n";
}

$dashboardCount = Schema::hasTable('tb_dashboards') ? Dashboard::count() : 0;
$roleDashCount = Schema::hasTable('tb_role_dashboard') ? \DB::table('tb_role_dashboard')->count() : 0;
echo "\n=== Dashboard data ===\n";
echo "  tb_dashboards rows: {$dashboardCount}\n";
echo "  tb_role_dashboard rows: {$roleDashCount}\n";
if ($dashboardCount === 0) {
    echo "  !! ว่าง — รัน: php artisan db:seed --class=DashboardSeeder\n";
}

if ($lookup === null) {
    echo "\nใส่ username/email: php scripts/diagnose-web-access.php your@email.com\n";
    exit(0);
}

$user = User::query()
    ->where('email', $lookup)
    ->orWhere('username', $lookup)
    ->orWhere('id', is_numeric($lookup) ? (int) $lookup : -1)
    ->first();

if (! $user) {
    echo "\nไม่พบผู้ใช้: {$lookup}\n";
    exit(1);
}

$user->load('roles');
$resolver = app(DashboardAccessResolver::class);

echo "\n=== User #{$user->id} ===\n";
echo "  name: {$user->name}\n";
echo "  inactive: {$user->inactive}\n";
echo "  isAdmin: ".($user->isAdmin() ? 'yes' : 'no')."\n";
echo "  canLoginWeb: ".($user->canLoginWeb() ? 'yes' : 'no')."\n";
echo "  defaultWebHome: ".$user->defaultWebHome()."\n";

echo "\n=== Roles ===\n";
if ($user->roles->isEmpty()) {
    echo "  (ไม่มีบทบาท — hasWebPermission จะผ่านทุกเมนูตาม logic เดิม)\n";
} else {
    foreach ($user->roles as $role) {
        $perms = array_keys(array_filter((array) ($role->web_permissions ?? [])));
        $dashCount = $role->dashboards()->count();
        echo "  - {$role->name} (inactive={$role->inactive}) web_permissions: ".implode(', ', $perms ?: ['(ว่าง)'])."\n";
        echo "    dashboards linked: {$dashCount}\n";
    }
}

$allowed = $resolver->allowedFor($user);
$active = $resolver->resolveActive($user);
echo "\n=== Dashboard access ===\n";
echo "  allowed dashboards: ".$allowed->pluck('code')->implode(', ')."\n";
echo "  active dashboard: ".($active?->code ?? 'NULL — จะ 403 ที่ /dashboard')."\n";

echo "\n=== Key permissions ===\n";
foreach (['dashboard', 'transactions', 'hospitals', 'settings', 'users'] as $key) {
    echo '  '.$key.': '.($user->hasWebPermission($key) ? 'yes' : 'NO')."\n";
}

echo "\n=== แนะนำแก้ ===\n";
if ($dashboardCount === 0) {
    echo "1. php artisan db:seed --class=DashboardSeeder\n";
}
if ($user->roles->isNotEmpty() && ! $user->hasWebPermission('dashboard') && str_contains($user->defaultWebHome(), 'dashboard')) {
    echo "2. เพิ่มสิทธิ์ dashboard ในบทบาท หรือเปลี่ยนหน้าแรก\n";
}
if ($allowed->isEmpty() && $user->hasWebPermission('dashboard')) {
    echo "3. มอบแดชบอร์ดให้บทบาท (หน้าแก้ไข Role) หรือรัน DashboardSeeder\n";
}
echo "4. php artisan cache:clear && logout/login ใหม่บน staging\n";
