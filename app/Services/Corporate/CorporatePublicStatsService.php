<?php

namespace App\Services\Corporate;

use App\Models\Corporate\SiteSetting;
use App\Models\Hospital;
use App\Models\User;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CorporatePublicStatsService
{
    /**
     * @return list<array{key: string, value: int, suffix: string, label: string, hint: string}>
     */
    public function summary(): array
    {
        return Cache::remember('corporate_stats_summary_v1', 3600, function () {
            $founded = (int) (SiteSetting::getValue('founded_year') ?? config('corporate.founded_year', 2004));
            $years = max(1, (int) now()->year - $founded);

            $customers = $this->overrideOr('stat_override_active_customers', function () {
                if (! SchemaCache::hasTable('tb_hospital')) {
                    return 500;
                }

                return $this->roundMarketing((int) Hospital::query()->where('inactive', 0)->count());
            });

            $fleet = $this->overrideOr('stat_override_fleet_vehicles', function () {
                if (! SchemaCache::hasTable('tb_car')) {
                    return 80;
                }

                return $this->roundMarketing((int) DB::table('tb_car')->where('inactive', 0)->count());
            });

            $staff = $this->overrideOr('stat_override_active_staff', function () {
                if (! SchemaCache::hasTable('tb_user')) {
                    return 250;
                }

                return $this->roundMarketing((int) User::query()->where('inactive', 0)->count());
            });

            return [
                [
                    'key' => 'years_experience',
                    'value' => $years,
                    'suffix' => '+',
                    'label' => 'ปีแห่งประสบการณ์',
                    'hint' => 'ให้บริการต่อเนื่อง',
                ],
                [
                    'key' => 'active_customers',
                    'value' => $customers,
                    'suffix' => '+',
                    'label' => 'ลูกค้าที่ใช้บริการ',
                    'hint' => 'โรงพยาบาลและองค์กร',
                ],
                [
                    'key' => 'fleet_vehicles',
                    'value' => $fleet,
                    'suffix' => '+',
                    'label' => 'รถเก็บขน',
                    'hint' => 'มาตรฐาน BIO-HAZARD',
                ],
                [
                    'key' => 'active_staff',
                    'value' => $staff,
                    'suffix' => '+',
                    'label' => 'บุคลากร',
                    'hint' => 'ผ่านการอบรม',
                ],
            ];
        });
    }

    private function overrideOr(string $settingKey, callable $compute): int
    {
        $override = SiteSetting::getValue($settingKey);
        if (is_numeric($override)) {
            return (int) $override;
        }

        return (int) $compute();
    }

    private function roundMarketing(int $n): int
    {
        if ($n <= 0) {
            return 0;
        }
        if ($n < 50) {
            return $n;
        }
        if ($n < 500) {
            return (int) (floor($n / 10) * 10);
        }

        return (int) (floor($n / 50) * 50);
    }
}
