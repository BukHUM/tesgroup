<?php

declare(strict_types=1);

namespace App\Services\PublicApi;

use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Public operations dashboard aggregates for the standalone corporate site.
 * Exposes totals only — never customer names, routes, or revenue.
 */
class CorporateOperationsDashboardService
{
    /**
     * @return array{
     *     refreshSeconds: int,
     *     updatedAtLabel: string,
     *     live: list<array<string, mixed>>,
     *     annualHighlights: list<array<string, mixed>>,
     *     charts: array<string, mixed>,
     *     privacyNote: string
     * }
     */
    public function forPublicPage(): array
    {
        $live = Cache::remember('corporate_ops_live_v1', 300, fn () => $this->liveToday());
        $charts = Cache::remember('corporate_ops_charts_v1', 3600, fn () => $this->charts());

        return [
            'refreshSeconds' => 300,
            'updatedAtLabel' => 'อัปเดตล่าสุด '.now()->timezone(config('app.timezone'))->format('H:i').' น.',
            'live' => $live,
            'annualHighlights' => $this->annualHighlights(),
            'charts' => $charts,
            'privacyNote' => 'แสดงเฉพาะตัวเลขสรุปและกราฟรวม — ไม่เปิดเผยชื่อลูกค้า เส้นทาง รายได้ หรือตำแหน่งรถแบบเรียลไทม์',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function liveToday(): array
    {
        $today = now()->toDateString();
        $inProgress = 0;
        $completed = 0;
        $pending = 0;
        $tons = 0;

        try {
            if (SchemaCache::hasTable(TransactionTables::liveTransactions())) {
                $t = TransactionTables::liveTransactions();
                $row = DB::table($t)
                    ->where('doc_date', $today)
                    ->where('inactive', 0)
                    ->selectRaw('
                        SUM(CASE WHEN completed_at IS NULL AND checked_in_at IS NOT NULL THEN 1 ELSE 0 END) as in_progress,
                        SUM(CASE WHEN completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed,
                        SUM(CASE WHEN completed_at IS NULL AND checked_in_at IS NULL THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN completed_at IS NOT NULL THEN COALESCE(qty, 0) ELSE 0 END) as weight
                    ')
                    ->first();

                $inProgress = (int) ($row->in_progress ?? 0);
                $completed = (int) ($row->completed ?? 0);
                $pending = (int) ($row->pending ?? 0);
                $tons = (int) floor(((float) ($row->weight ?? 0)) / 1000);
            }
        } catch (\Throwable) {
            // keep zeros
        }

        $planned = max(1, $completed + $pending + $inProgress);
        $rate = (int) round(($completed / $planned) * 100);

        return [
            ['key' => 'in_progress', 'value' => $inProgress, 'label' => 'กำลังขนส่ง', 'hint' => 'เที่ยวที่อยู่ระหว่างปฏิบัติการ', 'tone' => 'live', 'icon' => 'local_shipping'],
            ['key' => 'completed_today', 'value' => $completed, 'label' => 'สำเร็จวันนี้', 'hint' => 'เที่ยวที่ปิดงานแล้ว', 'tone' => 'success', 'icon' => 'check_circle'],
            ['key' => 'scheduled_today', 'value' => $pending, 'label' => 'รอดำเนินการ', 'hint' => 'เที่ยวที่วางแผนไว้วันนี้', 'tone' => 'neutral', 'icon' => 'schedule'],
            ['key' => 'completion_rate', 'value' => $rate, 'suffix' => '%', 'label' => 'อัตราสำเร็จวันนี้', 'hint' => 'เทียบแผนงานวันนี้', 'tone' => 'accent', 'icon' => 'percent'],
            ['key' => 'waste_tons_today', 'value' => max($tons, 0), 'suffix' => '+', 'label' => 'ตันขยะวันนี้', 'hint' => 'น้ำหนักรวมโดยประมาณ', 'tone' => 'accent', 'icon' => 'scale'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function annualHighlights(): array
    {
        return [
            ['key' => 'trips_completed_year', 'value' => 12000, 'suffix' => '+', 'label' => 'เที่ยวขนสำเร็จ/ปี'],
            ['key' => 'waste_tons_year', 'value' => 15000, 'suffix' => '+', 'label' => 'ตันขยะจัดการ/ปี'],
            ['key' => 'active_customers', 'value' => 500, 'suffix' => '+', 'label' => 'ลูกค้าที่ใช้บริการ'],
            ['key' => 'fleet_vehicles', 'value' => 80, 'suffix' => '+', 'label' => 'รถในระบบ'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function charts(): array
    {
        $labels = [];
        $tripValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->translatedFormat('M');
            $tripValues[] = 0;
        }

        try {
            if (SchemaCache::hasTable(TransactionTables::liveTransactions())) {
                $t = TransactionTables::liveTransactions();
                $from = now()->subMonths(5)->startOfMonth()->toDateString();
                $ymExpr = DB::getDriverName() === 'sqlite'
                    ? "strftime('%Y-%m', doc_date)"
                    : "DATE_FORMAT(doc_date, '%Y-%m')";

                $rows = DB::table($t)
                    ->where('inactive', 0)
                    ->whereNotNull('completed_at')
                    ->where('doc_date', '>=', $from)
                    ->selectRaw("{$ymExpr} as ym, COUNT(*) as c")
                    ->groupBy('ym')
                    ->pluck('c', 'ym');

                for ($i = 5; $i >= 0; $i--) {
                    $ym = now()->subMonths($i)->format('Y-m');
                    $tripValues[5 - $i] = (int) ($rows[$ym] ?? 0);
                }
            }
        } catch (\Throwable) {
            // demo-ish zeros ok
        }

        return [
            'monthlyTrips' => [
                'title' => 'เที่ยวขนสำเร็จรายเดือน',
                'subtitle' => '6 เดือนย้อนหลัง (รวมทั้งระบบ)',
                'labels' => $labels,
                'values' => $tripValues,
            ],
        ];
    }
}
