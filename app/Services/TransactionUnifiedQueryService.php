<?php

namespace App\Services;

use App\Support\TransactionTables;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Query helpers over vw_transaction_all (live ∪ archive) for listings and stats.
 *
 * Performance (Phase 6): ใช้ {@see resolveIndexTable()} — ช่วงวันล่าสุด query live เท่านั้น;
 * overdue / search ใช้ unified view
 */
class TransactionUnifiedQueryService
{
    public function baseTableAlias(string $alias = 't'): Builder
    {
        return $this->tableAlias(TransactionTables::allTransactions(), $alias);
    }

    public function liveTableAlias(string $alias = 't'): Builder
    {
        return $this->tableAlias(TransactionTables::liveTransactions(), $alias);
    }

    public function indexTableAlias(
        Request $request,
        string $startDate,
        string $endDate,
        string $alias = 't',
    ): Builder {
        return $this->tableAlias($this->resolveIndexTable($request, $startDate, $endDate), $alias);
    }

    /**
     * เลือกตารางสำหรับหน้ารายการธุรกรรม — live หรือ unified view.
     */
    public function resolveIndexTable(Request $request, string $startDate, string $endDate): string
    {
        if (! config('transaction.unified_query.prefer_live_table', true)) {
            return TransactionTables::allTransactions();
        }

        if ($request->filled('search')) {
            return TransactionTables::allTransactions();
        }

        if ($request->input('status') === 'overdue') {
            return TransactionTables::allTransactions();
        }

        if (! TransactionTables::hasTransactionArchive()) {
            return TransactionTables::liveTransactions();
        }

        $days = max(1, (int) config('transaction.unified_query.live_only_within_days', 120));
        $cutoff = now()->subDays($days)->format('Y-m-d');

        if ($startDate >= $cutoff && $endDate >= $cutoff) {
            return TransactionTables::liveTransactions();
        }

        return TransactionTables::allTransactions();
    }

    private function tableAlias(string $table, string $alias): Builder
    {
        return DB::table($table.' as '.$alias);
    }

    /**
     * Apply the same filters as the transaction index (dates, search, status, waste/hospital/factory/driver).
     */
    public function applyIndexFilters(
        Builder $query,
        Request $request,
        string $startDate,
        string $endDate,
        string $alias = 't',
        bool $applyDateRange = true,
        bool $ignoreStatusFilter = false,
    ): void {
        $status = $request->input('status');

        if (! $request->filled('search') && $applyDateRange && $status !== 'overdue') {
            $query->whereBetween($alias.'.doc_date', [$startDate, $endDate]);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search, $alias) {
                $q->where($alias.'.ref_no', 'like', "%{$search}%")
                    ->orWhere($alias.'.id', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT('TN-', LPAD({$alias}.id, 8, '0')) LIKE ?", ["%{$search}%"])
                    ->orWhere($alias.'.note', 'like', "%{$search}%")
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_hospital as h2')
                            ->whereColumn('h2.id', $alias.'.hospital_id')
                            ->where('h2.hospital_name', 'like', "%{$search}%");
                    })
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_factory as f2')
                            ->whereColumn('f2.id', $alias.'.factory_id')
                            ->where('f2.full_name', 'like', "%{$search}%");
                    })
                    ->orWhereExists(function ($sub) use ($search, $alias) {
                        $sub->selectRaw('1')
                            ->from('tb_waste_type as w2')
                            ->whereColumn('w2.id', $alias.'.waste_type_id')
                            ->where('w2.waste_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status') && ! $ignoreStatusFilter) {
            $today = now()->format('Y-m-d');

            if ($status === 'pending') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.checked_in_at')
                    ->whereNull($alias.'.departure_started_at')
                    ->whereNull($alias.'.completed_at')
                    ->where($alias.'.doc_date', '=', $today);
            } elseif ($status === 'scheduled') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.completed_at')
                    ->where($alias.'.doc_date', '>', $today);
            } elseif ($status === 'in_progress') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.completed_at')
                    ->where($alias.'.doc_date', '>=', $today);
                $this->whereHasOperationalActivity($query, $alias);
            } elseif ($status === 'completed') {
                $query->where($alias.'.inactive', 0)->whereNotNull($alias.'.completed_at');
            } elseif ($status === 'overdue') {
                $query->where($alias.'.inactive', 0)
                    ->whereNull($alias.'.completed_at')
                    ->whereNull($alias.'.backlog_resolved_at')
                    ->where($alias.'.doc_date', '<', $today);
            } elseif ($status === 'cancelled') {
                $query->where($alias.'.inactive', 1);
            }
        }

        if ($request->filled('waste_type')) {
            $query->where($alias.'.waste_type_id', $request->waste_type);
        }

        if ($request->filled('hospital_id')) {
            $query->where($alias.'.hospital_id', $request->hospital_id);
        }

        if ($request->filled('factory_id')) {
            $query->where($alias.'.factory_id', $request->factory_id);
        }

        if ($request->filled('route_parent_zone_id')) {
            $query->where($alias.'.route_parent_zone_id', (int) $request->route_parent_zone_id);
        }

        if ($request->filled('driver_id')) {
            $query->where($alias.'.driver_id', $request->driver_id);
        }

        $this->applySurveyFilter($query, $request->input('survey'), $alias);
    }

    /**
     * กรองตามสถานะแบบประเมินลูกค้า (tb_collection_satisfaction).
     */
    public function applySurveyFilter(Builder $query, ?string $survey, string $alias = 't'): void
    {
        if (! $survey) {
            return;
        }

        if ($survey === 'rated') {
            $query->whereExists(function ($sub) use ($alias) {
                $sub->selectRaw('1')
                    ->from('tb_collection_satisfaction as cs')
                    ->whereColumn('cs.transaction_id', $alias.'.id');
            });

            return;
        }

        if ($survey === 'survey_pending') {
            $query->whereNotNull($alias.'.hospital_checked_out_at')
                ->whereNotExists(function ($sub) use ($alias) {
                    $sub->selectRaw('1')
                        ->from('tb_collection_satisfaction as cs')
                        ->whereColumn('cs.transaction_id', $alias.'.id');
                });

            return;
        }

        if ($survey === 'survey_low') {
            $query->whereExists(function ($sub) use ($alias) {
                $sub->selectRaw('1')
                    ->from('tb_collection_satisfaction as cs')
                    ->whereColumn('cs.transaction_id', $alias.'.id')
                    ->where('cs.score', '<=', 2);
            });
        }
    }

    /**
     * @return array{cards: array<int, array<string, mixed>>, total_for_percent: int}
     */
    public function indexStats(Request $request, string $startDate, string $endDate): array
    {
        $indexTable = $this->resolveIndexTable($request, $startDate, $endDate);
        $unifiedTable = TransactionTables::allTransactions();
        $today = now()->format('Y-m-d');

        $countsQuery = $this->tableAlias($indexTable, 't');
        $this->applyIndexFilters($countsQuery, $request, $startDate, $endDate, 't', true, true);

        $counts = $countsQuery->selectRaw('
            SUM(CASE WHEN t.inactive = 0 THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN t.inactive = 0 AND t.doc_date > ? THEN 1 ELSE 0 END) as scheduled,
            SUM(CASE WHEN t.inactive = 0 AND t.checked_in_at IS NULL AND t.departure_started_at IS NULL AND t.completed_at IS NULL AND t.doc_date = ? THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN t.inactive = 0 AND t.completed_at IS NULL AND t.doc_date >= ? AND (t.checked_in_at IS NOT NULL OR t.departure_started_at IS NOT NULL) THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN t.inactive = 0 AND t.completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed
        ', [$today, $today, $today])->first();

        $overdueQuery = $this->tableAlias($unifiedTable, 't');
        $this->applyIndexFilters($overdueQuery, $request, $startDate, $endDate, 't', false, true);
        $overdue = (int) $overdueQuery
            ->where('t.inactive', 0)
            ->whereNull('t.completed_at')
            ->whereNull('t.backlog_resolved_at')
            ->where('t.doc_date', '<', $today)
            ->count();

        $totalActive = (int) ($counts->total_active ?? 0);
        $subtitle = $startDate === $endDate
            ? \Carbon\Carbon::parse($startDate)->format('d/m/Y')
            : \Carbon\Carbon::parse($startDate)->format('d/m/Y').' - '.\Carbon\Carbon::parse($endDate)->format('d/m/Y');

        $cards = [
            [
                'title' => 'รายการทั้งหมด',
                'value' => $totalActive,
                'icon' => 'fas fa-clipboard-list',
                'color' => 'primary',
                'subtitle' => $subtitle,
                'description' => 'รายการขนส่งมูลฝอยทั้งหมดในระบบ',
                'filter_value' => '',
            ],
            [
                'title' => 'รอถึงวันเก็บขน',
                'value' => (int) ($counts->scheduled ?? 0),
                'icon' => 'fas fa-calendar-plus',
                'color' => 'purple',
                'subtitle' => 'รายการ',
                'description' => 'สร้างล่วงหน้าจากชุดทำซ้ำ • ยังไม่ถึงวัน doc_date',
                'filter_value' => 'scheduled',
            ],
            [
                'title' => 'รอการดำเนินการ',
                'value' => (int) ($counts->pending ?? 0),
                'icon' => 'fas fa-clock',
                'color' => 'warning',
                'subtitle' => 'รายการ',
                'description' => 'วันนี้ถึงกำหนดเก็บขน • ยังไม่เริ่มดำเนินการ',
                'filter_value' => 'pending',
            ],
            [
                'title' => 'เกินกำหนด',
                'value' => $overdue,
                'icon' => 'fas fa-exclamation-triangle',
                'color' => 'orange',
                'subtitle' => 'รายการ',
                'description' => 'วันก่อนหน้าหรือย้อนหลัง • ยังไม่เสร็จ (ไม่เช็คอิน/ค้างเก็บ/ยังไม่ส่งโรงกำจัด)',
                'filter_value' => 'overdue',
            ],
            [
                'title' => 'กำลังดำเนินการ',
                'value' => (int) ($counts->in_progress ?? 0),
                'icon' => 'fas fa-truck',
                'color' => 'info',
                'subtitle' => 'รายการ',
                'description' => 'เริ่มแล้ว (เดินทาง/ใกล้ถึง/เช็คอิน) • ยังไม่เสร็จสิ้น',
                'filter_value' => 'in_progress',
            ],
            [
                'title' => 'เสร็จสิ้น',
                'value' => (int) ($counts->completed ?? 0),
                'icon' => 'fas fa-check-circle',
                'color' => 'success',
                'subtitle' => 'รายการ',
                'description' => 'เซ็นรับที่โรงกำจัดแล้ว (หรือกดเสร็จสิ้นทดสอบจากเว็บ)',
                'filter_value' => 'completed',
            ],
        ];

        return [
            'cards' => $cards,
            'total_for_percent' => $totalActive,
        ];
    }

    /**
     * มีการเริ่มงานแล้ว: เช็คอิน หรือเริ่มเดินทาง (รวมใกล้ถึง)
     */
    private function whereHasOperationalActivity(Builder $query, string $alias = 't'): void
    {
        $query->where(function ($q) use ($alias) {
            $q->whereNotNull($alias.'.checked_in_at')
                ->orWhereNotNull($alias.'.departure_started_at');
        });
    }
}
