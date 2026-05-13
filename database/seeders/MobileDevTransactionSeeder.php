<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Demo data for mobile app / dashboard: hospitals, factory, waste type, car,
 * tb_transaction spread over the last ~35 days (ref_no prefix M-DEV-).
 *
 * Run (recommended):
 *   MOBILE_DEV_SEED=true php artisan db:seed --class=MobileDevTransactionSeeder
 *
 * Or on local without env:
 *   php artisan db:seed --class=MobileDevTransactionSeeder
 *
 * Idempotent: deletes previous rows with ref_no LIKE 'M-DEV-%' then re-seeds.
 */
class MobileDevTransactionSeeder extends Seeder
{
    public const REF_PREFIX = 'M-DEV-';

    /** Calendar days back from today (inclusive of today). */
    public const DAYS_BACK = 35;

    public function run(): void
    {
        if (! $this->allowedToRun()) {
            $this->command?->warn(
                'MobileDevTransactionSeeder skipped. Set MOBILE_DEV_SEED=true or run in APP_ENV=local.'
            );

            return;
        }

        if (! Schema::hasTable('tb_transaction')) {
            $this->command?->error('Table tb_transaction not found. Run migrations first.');

            return;
        }

        DB::transaction(function () {
            $this->purgeDevTransactions();

            $adminId = (int) (DB::table('tb_user')->where('inactive', 0)->orderBy('id')->value('id') ?? 1);

            $factoryId = $this->ensureFactory($adminId);
            $hospitalIds = $this->ensureHospitals($adminId);
            $wasteTypeId = $this->ensureWasteType($adminId);
            $carId = $this->ensureCar($adminId);

            $this->syncAppVersionRow();

            $start = Carbon::today()->subDays(self::DAYS_BACK - 1);
            $end = Carbon::today();
            $seq = 0;

            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $docDate = $day->toDateString();
                $perDay = random_int(2, 4);

                for ($i = 0; $i < $perDay; $i++) {
                    $seq++;
                    $refNo = self::REF_PREFIX.$day->format('Ymd').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                    if (strlen($refNo) > 25) {
                        $refNo = substr($refNo, 0, 25);
                    }

                    $hospitalId = $hospitalIds[array_rand($hospitalIds)];
                    $roll = random_int(1, 100);
                    $timeIn = null;
                    $timeOut = null;

                    if ($roll <= 42) {
                        $h0 = random_int(7, 12);
                        $m0 = random_int(0, 59);
                        $timeIn = sprintf('%02d%02d%02d', $h0, $m0, 0);
                        $h1 = min(17, $h0 + random_int(2, 5));
                        $m1 = random_int(0, 59);
                        $timeOut = sprintf('%02d%02d%02d', $h1, $m1, 0);
                    } elseif ($roll <= 78) {
                        $h0 = random_int(7, 14);
                        $m0 = random_int(0, 59);
                        $timeIn = sprintf('%02d%02d%02d', $h0, $m0, 0);
                    }

                    $now = now();
                    DB::table('tb_transaction')->insert([
                        'inactive' => 0,
                        'doc_date' => $docDate,
                        'ref_no' => $refNo,
                        'hospital_id' => $hospitalId,
                        'factory_id' => $factoryId,
                        'driver_id' => $adminId,
                        'worker_id1' => null,
                        'worker_id2' => null,
                        'worker_id3' => null,
                        'worker_id4' => null,
                        'worker_id5' => null,
                        'car_id' => $carId,
                        'waste_type_id' => $wasteTypeId,
                        'tank_ids' => null,
                        'note' => 'seed:MobileDevTransactionSeeder',
                        'ref_transaction_id' => null,
                        'created_by' => $adminId,
                        'request_edit_by' => null,
                        'approve_edit_by' => null,
                        'edit_by' => null,
                        'new_transaction_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                        'time_in' => $timeIn,
                        'time_out' => $timeOut,
                        'tankcar' => 'N',
                        'qty' => random_int(1, 8),
                        'plan_id' => null,
                        'plan_group' => null,
                        'contract_id' => null,
                        'tn_contract_id' => null,
                        'update_by' => null,
                    ]);
                }
            }
        });

        $count = DB::table('tb_transaction')->where('ref_no', 'like', self::REF_PREFIX.'%')->count();
        $this->command?->info("MobileDevTransactionSeeder: {$count} rows (ref_no ".self::REF_PREFIX.'*), last '.self::DAYS_BACK.' days.');
    }

    protected function allowedToRun(): bool
    {
        if (filter_var(env('MOBILE_DEV_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
            return true;
        }

        return app()->environment('local');
    }

    protected function purgeDevTransactions(): void
    {
        DB::table('tb_transaction')->where('ref_no', 'like', self::REF_PREFIX.'%')->delete();
    }

    /**
     * @return list<int>
     */
    protected function ensureHospitals(int $adminId): array
    {
        $ids = [];
        $names = [
            ['name' => '[DEV] โรงพยาบาลตัวอย่าง ก.', 'code' => 'HDEV01'],
            ['name' => '[DEV] โรงพยาบาลตัวอย่าง ข.', 'code' => 'HDEV02'],
            ['name' => '[DEV] คลินิกตัวอย่าง', 'code' => 'HDEV03'],
        ];

        foreach ($names as $row) {
            $existing = DB::table('tb_hospital')
                ->where('hospital_code', $row['code'])
                ->where('inactive', 0)
                ->value('id');

            if ($existing) {
                $ids[] = (int) $existing;

                continue;
            }

            $ids[] = (int) DB::table('tb_hospital')->insertGetId([
                'inactive' => 0,
                'hospital_name' => $row['name'],
                'tel' => '021234567',
                'time_in' => '08:00:00',
                'time_out' => '17:00:00',
                'latitude' => '13.7563',
                'longitude' => '100.5018',
                'hospital_code' => $row['code'],
                'hospital_type' => 'DEV',
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $ids;
    }

    protected function ensureFactory(int $adminId): int
    {
        $code = 'FDEV01';
        $id = DB::table('tb_factory')->where('factory_code', $code)->where('inactive', 0)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('tb_factory')->insertGetId([
            'inactive' => 0,
            'shot_name' => '[DEV] โรงเผา',
            'full_name' => '[DEV] โรงงานกำจัดมูลฝอยตัวอย่าง',
            'factory_code' => $code,
            'address' => 'กรุงเทพฯ (ข้อมูลทดสอบ)',
            'phone' => '021111222',
            'parent_zone_id' => null,
            'update_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function ensureWasteType(int $adminId): int
    {
        $name = '[DEV] มูลฝอยทั่วไป';
        $id = DB::table('tb_waste_type')->where('waste_name', $name)->where('inactive', 0)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('tb_waste_type')->insertGetId([
            'inactive' => 0,
            'waste_name' => $name,
            'note' => 'seed:MobileDevTransactionSeeder',
            'update_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function ensureCar(int $adminId): int
    {
        $no = '1กข-9999';
        $id = DB::table('tb_car')->where('car_no', $no)->where('inactive', 0)->value('id');
        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('tb_car')->insertGetId([
            'inactive' => 0,
            'car_no' => $no,
            'note' => 'seed:MobileDevTransactionSeeder',
            'car_approve_act' => 1,
            'update_by' => $adminId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Align API appver with mobile client (see mobile_app Services.appVersion).
     */
    protected function syncAppVersionRow(): void
    {
        if (! Schema::hasTable('tb_appversion')) {
            return;
        }

        $target = '1.21';
        DB::table('tb_appversion')->where('inactive', 0)->update(['is_latest' => false]);

        $exists = DB::table('tb_appversion')
            ->where('app_name', 'TES Mobile')
            ->where('platform', 'all')
            ->first();

        $payload = [
            'inactive' => 0,
            'app_name' => 'TES Mobile',
            'version' => $target,
            'build_number' => '121',
            'platform' => 'all',
            'release_notes' => 'Seeded for development (MobileDevTransactionSeeder)',
            'download_url' => null,
            'is_force_update' => false,
            'is_latest' => true,
            'release_date' => now()->toDateString(),
            'update_by' => 1,
            'updated_at' => now(),
        ];

        if ($exists) {
            DB::table('tb_appversion')->where('id', $exists->id)->update($payload);
        } else {
            $payload['created_at'] = now();
            DB::table('tb_appversion')->insert($payload);
        }
    }
}
