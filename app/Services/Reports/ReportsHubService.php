<?php

namespace App\Services\Reports;

use App\Support\SchemaCache;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * ข้อมูล KPI + กราฟหน้า hub รายงาน (/reports)
 */
class ReportsHubService
{
    /** @var array<string, int> */
    private array $completedCountMemo = [];

    /**
     * @return array{
     *     period_label: string,
     *     date_from: string,
     *     date_to: string,
     *     kpis: array<string, int|float>,
     *     status_chart: array{labels: list<string>, values: list<int>, colors: list<string>},
     *     waste_chart: array{labels: list<string>, values: list<float>, colors: list<string>},
     *     daily_chart: array{labels: list<string>, txn_counts: list<int>, weights: list<float>}
     * }
     */
    public function executiveSnapshot(?Carbon $from = null, ?Carbon $to = null): array
    {
        $to = ($to ?? now())->copy()->startOfDay();
        $from = ($from ?? now()->subDays(29))->copy()->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->subDays(29), $to];
        }

        $dateFrom = $from->toDateString();
        $dateTo = $to->toDateString();
        $cacheKey = 'reports_hub_snapshot_'.$dateFrom.'_'.$dateTo;

        return Cache::remember($cacheKey, 180, function () use ($from, $to, $dateFrom, $dateTo) {
            return [
                'period_label' => $from->format('d/m/Y').' – '.$to->format('d/m/Y'),
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'kpis' => $this->kpis($dateFrom, $dateTo),
                'status_chart' => $this->statusChart($dateFrom, $dateTo),
                'waste_chart' => $this->wasteWeightChart($dateFrom, $dateTo),
                'daily_chart' => $this->dailyTrendChart($dateFrom, $dateTo),
            ];
        });
    }

    /**
     * แคตตาล็อกรายงานจัดหมวด — สำหรับค้นหา/กรองบนหน้า hub
     *
     * @return list<array{id: string, category: string, category_key: string, title: string, short_title?: string, description: string, href: string, icon: string, accent: string, keywords: string}>
     */
    public function catalog(): array
    {
        $cw = fn (array $q) => route('reports.collection-weights', $q);

        return [
            [
                'id' => 'weight-summary',
                'category' => 'น้ำหนัก & เอกสาร ตช.',
                'category_key' => 'weight',
                'title' => 'รายงานสรุปรวมน้ำหนักมูลฝอย',
                'short_title' => 'สรุปน้ำหนัก',
                'description' => 'สรุปน้ำหนักตามโรงพยาบาล — เลือกสายงานอย่างเดียวได้',
                'href' => $cw(['report' => 'weight', 'mode' => 'summary']),
                'icon' => 'fa-scale-balanced',
                'accent' => 'indigo',
                'keywords' => 'น้ำหนัก สรุป summary weight มูลฝอย',
            ],
            [
                'id' => 'weight-inspection',
                'category' => 'น้ำหนัก & เอกสาร ตช.',
                'category_key' => 'weight',
                'title' => 'ใบตรวจน้ำหนักมูลฝอย',
                'short_title' => 'ใบตรวจน้ำหนัก',
                'description' => 'ใบตรวจรับน้ำหนักรายสาย/รพ. สำหรับตรวจทานและพิมพ์',
                'href' => $cw(['report' => 'weight', 'mode' => 'inspection']),
                'icon' => 'fa-clipboard-check',
                'accent' => 'violet',
                'keywords' => 'ใบตรวจ inspection น้ำหนัก ตรวจรับ',
            ],
            [
                'id' => 'tank-count',
                'category' => 'น้ำหนัก & เอกสาร ตช.',
                'category_key' => 'weight',
                'title' => 'รายงานจำนวนถังมูลฝอย',
                'short_title' => 'จำนวนถัง',
                'description' => 'นับจำนวนถังตามสถานที่ในช่วงวันที่ที่เลือก',
                'href' => $cw(['report' => 'tank_count']),
                'icon' => 'fa-boxes-stacked',
                'accent' => 'fuchsia',
                'keywords' => 'ถัง tank count จำนวนถัง สถานที่',
            ],
            [
                'id' => 'tor-chor',
                'category' => 'น้ำหนัก & เอกสาร ตช.',
                'category_key' => 'weight',
                'title' => 'เอกสารกำกับการขนส่งมูลฝอยติดเชื้อ (ตช.)',
                'short_title' => 'เอกสาร ตช.',
                'description' => 'พิมพ์ ตช.01–05 จากรายการเก็บขน (A5) — ลายเซ็นจากมือถือ',
                'href' => route('reports.tor-chor'),
                'icon' => 'fa-file-medical',
                'accent' => 'sky',
                'keywords' => 'ตช tor chor เอกสารกำกับ ขนส่ง ติดเชื้อ pdf',
            ],
            [
                'id' => 'satisfaction',
                'category' => 'อื่นๆ',
                'category_key' => 'other',
                'title' => 'ความพึงพอใจการเก็บขน',
                'short_title' => 'ความพึงพอใจ',
                'description' => 'สรุปคะแนน อัตราตอบกลับ และรายการคะแนนต่ำ',
                'href' => route('collection-satisfaction.index'),
                'icon' => 'fa-star',
                'accent' => 'amber',
                'keywords' => 'ความพึงพอใจ satisfaction คะแนน ลูกค้า',
            ],
            [
                'id' => 'daily',
                'category' => 'อื่นๆ',
                'category_key' => 'other',
                'title' => 'สถิติรายวัน',
                'short_title' => 'สถิติรายวัน',
                'description' => 'สรุปรายการเก็บขนตามวันที่เลือก',
                'href' => route('reports.daily'),
                'icon' => 'fa-calendar-day',
                'accent' => 'blue',
                'keywords' => 'สถิติรายวัน ประจำวัน daily รายวัน',
            ],
            [
                'id' => 'monthly',
                'category' => 'อื่นๆ',
                'category_key' => 'other',
                'title' => 'สถิติรายเดือน',
                'short_title' => 'สถิติรายเดือน',
                'description' => 'สถิติและประสิทธิภาพรายเดือน',
                'href' => route('reports.monthly'),
                'icon' => 'fa-calendar-alt',
                'accent' => 'emerald',
                'keywords' => 'สถิติรายเดือน ประจำเดือน monthly รายเดือน',
            ],
            [
                'id' => 'checkin',
                'category' => 'อื่นๆ',
                'category_key' => 'other',
                'title' => 'พิกัดเช็คอินเริ่มงาน',
                'short_title' => 'พิกัดเช็คอิน',
                'description' => 'จุดสแกนจริงเทียบกับโรงกำจัด — มีลิงก์ Google Maps',
                'href' => route('reports.checkin-location'),
                'icon' => 'fa-location-dot',
                'accent' => 'cyan',
                'keywords' => 'เช็คอิน checkin พิกัด gps โรงกำจัด',
            ],
        ];
    }

    /** รหัสรายการที่ active บนแถบรายงาน ตามหน้า/พารามิเตอร์ปัจจุบัน */
    public function activeCatalogId(?string $report = null, ?string $mode = null, ?string $page = null): ?string
    {
        if ($page === 'tor-chor') {
            return 'tor-chor';
        }
        if ($page === 'satisfaction') {
            return 'satisfaction';
        }
        if ($page === 'daily') {
            return 'daily';
        }
        if ($page === 'monthly') {
            return 'monthly';
        }
        if ($page === 'checkin') {
            return 'checkin';
        }

        $report = $report ?? '';
        $mode = $mode ?? '';

        if ($report === 'tank_count') {
            return 'tank-count';
        }
        if ($report === 'weight' && $mode === 'inspection') {
            return 'weight-inspection';
        }
        if ($report === 'weight') {
            return 'weight-summary';
        }

        return null;
    }

    /**
     * @return array{transactions: int, waste_kg: float, tanks: int, hospitals: int, confirmed: int, completion_pct: float}
     */
    private function kpis(string $dateFrom, string $dateTo): array
    {
        if (! SchemaCache::hasTable('tb_transaction')) {
            return [
                'transactions' => 0,
                'waste_kg' => 0.0,
                'tanks' => 0,
                'hospitals' => 0,
                'confirmed' => 0,
                'completion_pct' => 0.0,
            ];
        }

        $tx = TransactionTables::allTransactions();
        $base = DB::table($tx)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$dateFrom, $dateTo]);

        $total = (clone $base)->count();
        $completed = $this->completedCount($dateFrom, $dateTo);
        $hospitals = (int) (clone $base)->whereNotNull('hospital_id')->distinct()->count('hospital_id');

        $confirmed = 0;
        if (SchemaCache::hasColumn('tb_transaction', 'customer_confirmed_at')) {
            $confirmed = (int) (clone $base)->whereNotNull('customer_confirmed_at')->count();
        }

        $weight = $this->sumWasteAndTanks($dateFrom, $dateTo);

        return [
            'transactions' => $total,
            'waste_kg' => $weight['waste_kg'],
            'tanks' => $weight['tanks'],
            'hospitals' => $hospitals,
            'confirmed' => $confirmed,
            'completion_pct' => $total > 0 ? round($completed * 100.0 / $total, 1) : 0.0,
        ];
    }

    /**
     * @return array{labels: list<string>, values: list<int>, colors: list<string>}
     */
    private function statusChart(string $dateFrom, string $dateTo): array
    {
        $empty = [
            'labels' => ['เสร็จสิ้น', 'กำลังดำเนินการ', 'รอดำเนินการ'],
            'values' => [0, 0, 0],
            'colors' => ['#10b981', '#3b82f6', '#f59e0b'],
        ];

        if (! SchemaCache::hasTable('tb_transaction')) {
            return $empty;
        }

        $tx = TransactionTables::allTransactions();
        $base = DB::table($tx)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$dateFrom, $dateTo]);

        $completed = $this->completedCount($dateFrom, $dateTo);

        $hasCheckin = SchemaCache::hasColumn('tb_transaction', 'checked_in_at');
        if ($hasCheckin) {
            $inProgress = (int) (clone $base)->whereNotNull('checked_in_at')->whereNull('time_out')->count();
            $pending = (int) (clone $base)->whereNull('checked_in_at')->whereNull('time_out')->count();
        } else {
            $inProgress = 0;
            $pending = (int) (clone $base)->whereNull('time_out')->count();
        }

        return [
            'labels' => $empty['labels'],
            'values' => [$completed, $inProgress, $pending],
            'colors' => $empty['colors'],
        ];
    }

    private function completedCount(string $dateFrom, string $dateTo): int
    {
        $key = $dateFrom.'|'.$dateTo;

        return $this->completedCountMemo[$key] ??= (int) DB::table(TransactionTables::allTransactions())
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$dateFrom, $dateTo])
            ->whereNotNull('time_out')
            ->count();
    }

    /**
     * @return array{labels: list<string>, values: list<float>, colors: list<string>}
     */
    private function wasteWeightChart(string $dateFrom, string $dateTo): array
    {
        $palette = ['#ef4444', '#f59e0b', '#6366f1', '#10b981', '#0ea5e9', '#8b5cf6', '#64748b'];

        if (! SchemaCache::hasTable('tb_transaction') || ! SchemaCache::hasTable('tb_transaction_dtl')) {
            return ['labels' => [], 'values' => [], 'colors' => []];
        }

        $tx = TransactionTables::allTransactions();
        $dtl = TransactionTables::allTransactionDtl();
        $hasDtlWt = SchemaCache::hasColumn('tb_transaction_dtl', 'waste_type_id');

        $wasteExpr = 'SUM(COALESCE(NULLIF(d.waste_weight, 0), CASE WHEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) > 0 THEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) ELSE 0 END))';

        $q = DB::table($tx.' as t')
            ->join($dtl.' as d', function ($join) {
                $join->on('d.transaction_id', '=', 't.id')->where('d.inactive', 0);
            })
            ->leftJoin('tb_waste_type as wt_h', 'wt_h.id', '=', 't.waste_type_id')
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$dateFrom, $dateTo]);

        if ($hasDtlWt) {
            $q->leftJoin('tb_waste_type as wt_d', 'wt_d.id', '=', 'd.waste_type_id')
                ->selectRaw("COALESCE(wt_d.waste_name, wt_h.waste_name, 'ไม่ระบุ') as waste_name")
                ->selectRaw("{$wasteExpr} as waste_kg")
                ->groupBy(DB::raw("COALESCE(wt_d.waste_name, wt_h.waste_name, 'ไม่ระบุ')"));
        } else {
            $q->selectRaw("COALESCE(wt_h.waste_name, 'ไม่ระบุ') as waste_name")
                ->selectRaw("{$wasteExpr} as waste_kg")
                ->groupBy(DB::raw("COALESCE(wt_h.waste_name, 'ไม่ระบุ')"));
        }

        $rows = $q->orderByDesc('waste_kg')->limit(8)->get();

        $labels = [];
        $values = [];
        $colors = [];
        foreach ($rows as $i => $row) {
            $kg = round((float) $row->waste_kg, 2);
            if ($kg <= 0) {
                continue;
            }
            $labels[] = (string) $row->waste_name;
            $values[] = $kg;
            $colors[] = $palette[$i % count($palette)];
        }

        return compact('labels', 'values', 'colors');
    }

    /**
     * @return array{labels: list<string>, txn_counts: list<int>, weights: list<float>}
     */
    private function dailyTrendChart(string $dateFrom, string $dateTo): array
    {
        $labels = [];
        $txnCounts = [];
        $weights = [];

        if (! SchemaCache::hasTable('tb_transaction')) {
            return ['labels' => $labels, 'txn_counts' => $txnCounts, 'weights' => $weights];
        }

        $tx = TransactionTables::allTransactions();
        $counts = DB::table($tx)
            ->where('inactive', 0)
            ->whereBetween('doc_date', [$dateFrom, $dateTo])
            ->selectRaw('DATE(doc_date) as d')
            ->selectRaw('COUNT(*) as c')
            ->groupBy(DB::raw('DATE(doc_date)'))
            ->pluck('c', 'd');

        $weightByDay = [];
        if (SchemaCache::hasTable('tb_transaction_dtl')) {
            $dtl = TransactionTables::allTransactionDtl();
            $weightByDay = DB::table($tx.' as t')
                ->join($dtl.' as d', function ($join) {
                    $join->on('d.transaction_id', '=', 't.id')->where('d.inactive', 0);
                })
                ->where('t.inactive', 0)
                ->whereBetween('t.doc_date', [$dateFrom, $dateTo])
                ->selectRaw('DATE(t.doc_date) as d')
                ->selectRaw('SUM(COALESCE(NULLIF(d.waste_weight, 0), CASE WHEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) > 0 THEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) ELSE 0 END)) as waste_kg')
                ->groupBy(DB::raw('DATE(t.doc_date)'))
                ->pluck('waste_kg', 'd')
                ->all();
        }

        $cursor = Carbon::parse($dateFrom)->startOfDay();
        $end = Carbon::parse($dateTo)->startOfDay();
        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $labels[] = $cursor->format('d/m');
            $txnCounts[] = (int) ($counts[$key] ?? 0);
            $weights[] = round((float) ($weightByDay[$key] ?? 0), 2);
            $cursor->addDay();
        }

        return [
            'labels' => $labels,
            'txn_counts' => $txnCounts,
            'weights' => $weights,
        ];
    }

    /**
     * @return array{waste_kg: float, tanks: int}
     */
    private function sumWasteAndTanks(string $dateFrom, string $dateTo): array
    {
        if (! SchemaCache::hasTable('tb_transaction_dtl')) {
            return ['waste_kg' => 0.0, 'tanks' => 0];
        }

        $tx = TransactionTables::allTransactions();
        $dtl = TransactionTables::allTransactionDtl();

        $row = DB::table($tx.' as t')
            ->join($dtl.' as d', function ($join) {
                $join->on('d.transaction_id', '=', 't.id')->where('d.inactive', 0);
            })
            ->where('t.inactive', 0)
            ->whereBetween('t.doc_date', [$dateFrom, $dateTo])
            ->selectRaw('SUM(COALESCE(NULLIF(d.waste_weight, 0), CASE WHEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) > 0 THEN COALESCE(d.tank_waste_weight, 0) - COALESCE(d.tank_weight, 0) ELSE 0 END)) as waste_kg')
            ->selectRaw('COUNT(d.id) as tanks')
            ->first();

        return [
            'waste_kg' => round((float) ($row->waste_kg ?? 0), 2),
            'tanks' => (int) ($row->tanks ?? 0),
        ];
    }
}
