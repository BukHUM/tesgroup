<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CloseStaleTankScanRowsCommand extends Command
{
    protected $signature = 'tanks:close-stale-scan-rows
                            {--execute : ปิดแถวจริง (ค่าเริ่มต้นคือ dry-run)}';

    protected $description = 'ปิดแถว tb_tank_no_scan เก่าที่ค้าง (fac/hos/car) ให้ถังพร้อมใช้งานตาม lifecycle ใหม่';

    public function handle(): int
    {
        if (! Schema::hasTable('tb_tank_no_scan')) {
            $this->error('ไม่พบตาราง tb_tank_no_scan');

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');
        $now = now();

        $facCount = (int) DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'fac')
            ->count();

        $staleHosCount = $this->countStaleHosRows();
        $staleCarCount = $this->countStaleCarRows();

        $this->info('แถว fac ที่ค้าง inactive=0: '.$facCount);
        $this->info('แถว hos ที่มี fac หลังสแกนลงลูกค้า: '.$staleHosCount);
        $this->info('แถว car ที่มี fac หลังขึ้นรถ: '.$staleCarCount);

        if (! $execute) {
            $this->warn('dry-run — ใส่ --execute เพื่อปิดแถวจริง');

            return self::SUCCESS;
        }

        $closedFac = DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'fac')
            ->update(['inactive' => 1, 'updated_at' => $now]);

        $closedHos = $this->closeStaleHosRows($now);
        $closedCar = $this->closeStaleCarRows($now);

        $this->info("ปิดแล้ว — fac: {$closedFac}, hos: {$closedHos}, car: {$closedCar}");

        return self::SUCCESS;
    }

    private function countStaleHosRows(): int
    {
        return (int) DB::table('tb_tank_no_scan as h')
            ->where('h.inactive', 0)
            ->where('h.dt_group', 'hos')
            ->whereExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('tb_tank_no_scan as f')
                    ->whereColumn('f.qr_id', 'h.qr_id')
                    ->where('f.dt_group', 'fac')
                    ->whereColumn('f.created_at', '>=', 'h.created_at');
            })
            ->count();
    }

    private function countStaleCarRows(): int
    {
        return (int) DB::table('tb_tank_no_scan as c')
            ->where('c.inactive', 0)
            ->where('c.dt_group', 'car')
            ->whereExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('tb_tank_no_scan as f')
                    ->whereColumn('f.qr_id', 'c.qr_id')
                    ->where('f.dt_group', 'fac')
                    ->whereColumn('f.created_at', '>=', 'c.created_at');
            })
            ->count();
    }

    private function closeStaleHosRows(mixed $now): int
    {
        $ids = DB::table('tb_tank_no_scan as h')
            ->where('h.inactive', 0)
            ->where('h.dt_group', 'hos')
            ->whereExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('tb_tank_no_scan as f')
                    ->whereColumn('f.qr_id', 'h.qr_id')
                    ->where('f.dt_group', 'fac')
                    ->whereColumn('f.created_at', '>=', 'h.created_at');
            })
            ->pluck('h.id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('tb_tank_no_scan')
            ->whereIn('id', $ids)
            ->update(['inactive' => 1, 'updated_at' => $now]);
    }

    private function closeStaleCarRows(mixed $now): int
    {
        $ids = DB::table('tb_tank_no_scan as c')
            ->where('c.inactive', 0)
            ->where('c.dt_group', 'car')
            ->whereExists(function ($q): void {
                $q->selectRaw('1')
                    ->from('tb_tank_no_scan as f')
                    ->whereColumn('f.qr_id', 'c.qr_id')
                    ->where('f.dt_group', 'fac')
                    ->whereColumn('f.created_at', '>=', 'c.created_at');
            })
            ->pluck('c.id');

        if ($ids->isEmpty()) {
            return 0;
        }

        return DB::table('tb_tank_no_scan')
            ->whereIn('id', $ids)
            ->update(['inactive' => 1, 'updated_at' => $now]);
    }
}
