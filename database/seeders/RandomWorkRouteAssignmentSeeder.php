<?php

namespace Database\Seeders;

use App\Models\Car;
use App\Models\ParentZone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * สุ่มมอบสายงานให้พนักงานในแผนกปฏิบัติงาน และให้รถทุกคัน
 * เพื่อให้ข้อมูลใกล้เคียงการใช้งานจริง (แดชบอร์ด / มือถือ / รถปฏิบัติงาน)
 *
 * แผนกเป้าหมาย:
 *   501 พนักงานขับรถ, 101 พนักงานเก็บขน → 1 สาย/คน
 *   201 EQM, 601 PQM → 1–5 สาย/คน (สุ่ม)
 *
 * Run:
 *   RANDOM_WORK_ROUTE_SEED=true php artisan db:seed --class=RandomWorkRouteAssignmentSeeder
 */
class RandomWorkRouteAssignmentSeeder extends Seeder
{
    /** @var list<string> */
    public const TARGET_DEPARTMENTS = ['501', '101', '201', '601'];

    /** แผนกภาคสนาม — มักปฏิบัติงานสายเดียว */
    private const FIELD_DEPARTMENTS = ['501', '101'];

    /** แผนกฝ่ายปฏิบัติการ — ดูแลหลายสาย */
    private const OFFICE_DEPARTMENTS = ['201', '601'];

    public function run(): void
    {
        if (! $this->allowedToRun()) {
            $this->command?->warn(
                'RandomWorkRouteAssignmentSeeder skipped. Set RANDOM_WORK_ROUTE_SEED=true or run in APP_ENV=local.'
            );

            return;
        }

        if (! Schema::hasTable('tb_user_parent_zone') || ! Schema::hasTable('tb_car_parent_zone')) {
            $this->command?->error('Run user/car parent zone migrations first.');

            return;
        }

        $routeIds = ParentZone::query()
            ->routes()
            ->active()
            ->orderBy('parent_zone_code')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if ($routeIds === []) {
            $this->command?->error('No active routes in tb_parent_zone.');

            return;
        }

        DB::transaction(function () use ($routeIds) {
            $userStats = $this->assignUserRoutes($routeIds);
            $carStats = $this->assignCarRoutes($routeIds);

            $this->command?->info(sprintf(
                'RandomWorkRouteAssignmentSeeder: %d users (%d links), %d cars (%d links), %d routes in pool.',
                $userStats['users'],
                $userStats['links'],
                $carStats['cars'],
                $carStats['links'],
                count($routeIds),
            ));
        });
    }

    protected function allowedToRun(): bool
    {
        if (filter_var(env('RANDOM_WORK_ROUTE_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }

    /**
     * @param  list<int>  $routeIds
     * @return array{users: int, links: int}
     */
    protected function assignUserRoutes(array $routeIds): array
    {
        $userIds = $this->targetUserIds();
        if ($userIds === []) {
            $this->command?->warn('No active users in target departments.');

            return ['users' => 0, 'links' => 0];
        }

        DB::table('tb_user_parent_zone')->whereIn('user_id', $userIds)->delete();

        $now = now();
        $rows = [];
        foreach ($userIds as $userId) {
            $deptIds = $this->departmentIdsForUser($userId);
            $count = $this->routeAssignmentCount($deptIds, count($routeIds));
            foreach ($this->pickRandomRoutes($routeIds, $count) as $routeId) {
                $rows[] = [
                    'user_id' => $userId,
                    'parent_zone_id' => $routeId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('tb_user_parent_zone')->insert($chunk);
        }

        return ['users' => count($userIds), 'links' => count($rows)];
    }

    /**
     * @param  list<int>  $routeIds
     * @return array{cars: int, links: int}
     */
    protected function assignCarRoutes(array $routeIds): array
    {
        $carIds = Car::query()
            ->active()
            ->excludingSentinel()
            ->orderBy('car_no')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($carIds === []) {
            $this->command?->warn('No active cars to assign.');

            return ['cars' => 0, 'links' => 0];
        }

        DB::table('tb_car_parent_zone')->whereIn('car_id', $carIds)->delete();

        $now = now();
        $rows = [];
        foreach ($carIds as $carId) {
            $picked = $this->pickRandomRoutes($routeIds, 1);
            $rows[] = [
                'car_id' => $carId,
                'parent_zone_id' => $picked[0],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('tb_car_parent_zone')->insert($chunk);
        }

        return ['cars' => count($carIds), 'links' => count($rows)];
    }

    /**
     * @return list<int>
     */
    protected function targetUserIds(): array
    {
        return DB::table('tb_user as u')
            ->where('u.inactive', 0)
            ->where(function ($q) {
                $q->whereIn('u.user_level', self::TARGET_DEPARTMENTS);
                if (Schema::hasTable('tb_user_department')) {
                    $q->orWhereIn('u.id', function ($sub) {
                        $sub->select('user_id')
                            ->from('tb_user_department')
                            ->whereIn('dep_id', self::TARGET_DEPARTMENTS);
                    });
                }
            })
            ->pluck('u.id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    protected function departmentIdsForUser(int $userId): array
    {
        $ids = [];

        if (Schema::hasTable('tb_user_department')) {
            $ids = DB::table('tb_user_department')
                ->where('user_id', $userId)
                ->whereIn('dep_id', self::TARGET_DEPARTMENTS)
                ->pluck('dep_id')
                ->map(fn ($id) => (string) $id)
                ->all();
        }

        $level = trim((string) (DB::table('tb_user')->where('id', $userId)->value('user_level') ?? ''));
        if ($level !== '' && in_array($level, self::TARGET_DEPARTMENTS, true)) {
            $ids[] = $level;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<string>  $deptIds
     */
    protected function routeAssignmentCount(array $deptIds, int $routePoolSize): int
    {
        if ($routePoolSize <= 0) {
            return 0;
        }

        if (array_intersect($deptIds, self::OFFICE_DEPARTMENTS) !== []) {
            return random_int(1, min(5, $routePoolSize));
        }

        if (array_intersect($deptIds, self::FIELD_DEPARTMENTS) !== []) {
            return 1;
        }

        return 1;
    }

    /**
     * @param  list<int>  $routeIds
     * @return list<int>
     */
    protected function pickRandomRoutes(array $routeIds, int $count): array
    {
        $count = max(0, min($count, count($routeIds)));
        if ($count === 0) {
            return [];
        }

        $pool = $routeIds;
        shuffle($pool);

        return array_slice($pool, 0, $count);
    }
}
