<?php

namespace App\Services;

use App\Models\Car;
use App\Models\ParentZone;
use App\Models\User;
use App\Support\SchemaCache;
use App\Support\TransactionRefNo;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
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

        // Search no longer forces the unified view — recent date windows stay on the live table.
        // (Date window may still be skipped in applyIndexFilters when searching.)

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
                    ->orWhere($alias.'.note', 'like', "%{$search}%");

                $this->orWhereRefNoCodeMatchesSearch($q, $search, $alias);

                $q->orWhereExists(function ($sub) use ($search, $alias) {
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

                $this->orWherePersonnelMatchesSearch($q, $search, $alias);
                $this->orWhereCarMatchesSearch($q, $search, $alias);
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
     * กรองรายการตามสายงานที่ผู้ใช้ดูแล — Super Admin / Admin / System Admin เห็นทุกสาย
     * ผู้ใช้ที่ยังไม่ถูกผูกสายงานไม่จำกัดเพิ่ม (สอดคล้อง TransactionCollectionWebPolicy)
     */
    public function applyWorkRouteScope(Builder|EloquentBuilder $query, ?User $user, string $alias = 't'): void
    {
        if ($user === null || $user->isAdmin()) {
            return;
        }

        $routeIds = $user->workRouteIds();
        if ($routeIds === []) {
            return;
        }

        $query->whereIn($alias.'.route_parent_zone_id', $routeIds);
    }

    /**
     * ตัวเลือกสายงานใน dropdown หน้ารายการ — admin เห็นทุกสาย, คนอื่นเฉพาะสายที่ดูแล
     *
     * @return list<array{id: int, label: string}>
     */
    /** @var array<string, list<array{id: int, label: string}>> */
    private array $filterRouteOptionsMemo = [];

    public function filterRouteOptions(?User $user): array
    {
        $memoKey = ($user?->id ?? 0).':'.(($user?->isAdmin() ?? false) ? 'admin' : 'scoped');

        return $this->filterRouteOptionsMemo[$memoKey] ??= $this->buildFilterRouteOptions($user);
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    private function buildFilterRouteOptions(?User $user): array
    {
        $query = ParentZone::query()
            ->active()
            ->routes()
            ->with($this->routeLabelEagerLoads())
            ->orderBy('parent_zone_code')
            ->orderBy('parent_zone_name');

        if ($user === null || ! $user->isAdmin()) {
            $routeIds = $user?->workRouteIds() ?? [];
            if ($routeIds === []) {
                return [];
            }
            $query->whereIn('id', $routeIds);
        }

        $useProvinceLabel = SchemaCache::hasTable('tb_thailand_province')
            && SchemaCache::hasTable('tb_parent_zone_thailand_province');

        return $query->get()
            ->map(function (ParentZone $route) use ($useProvinceLabel) {
                $label = $useProvinceLabel
                    ? $route->routeListLabel()
                    : trim(($route->parent_zone_code ?? '').' '.($route->parent_zone_name ?? ''));

                return [
                    'id' => (int) $route->id,
                    'label' => $label !== '' ? $label : '—',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * ตัด route_parent_zone_id ที่อยู่นอกสิทธิ์ออกจาก request ก่อนกรอง
     *
     * @param  list<int>|null  $allowedRouteIds  ถ้าส่งมาแล้ว (จาก filterRouteOptions) จะไม่ query ซ้ำ
     */
    public function sanitizeRouteFilter(Request $request, ?User $user, ?array $allowedRouteIds = null): void
    {
        if (! $request->filled('route_parent_zone_id')) {
            return;
        }

        if ($user !== null && $user->isAdmin()) {
            return;
        }

        $allowed = $allowedRouteIds ?? collect($this->filterRouteOptions($user))->pluck('id')->all();
        $requested = (int) $request->input('route_parent_zone_id');
        if (! in_array($requested, $allowed, true)) {
            $request->merge(['route_parent_zone_id' => null]);
        }
    }

    /**
     * คำแนะนำค้นหาสำหรับ dropdown หน้ารายการ (รหัสรายการ / พนักงาน / ทะเบียนรถ)
     *
     * @return list<array{type: string, category: string, displayText: string, searchValue: string, id?: int}>
     */
    public function autocompleteSuggestions(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        $limit = max(1, min(50, $limit));
        $perGroup = max(3, (int) ceil($limit / 3));

        return array_slice(array_merge(
            $this->suggestPersonnel($query, $perGroup),
            $this->suggestCars($query, $perGroup),
            $this->suggestTransactions($query, $perGroup),
        ), 0, $limit);
    }

    /**
     * @return list<array{type: string, category: string, displayText: string, searchValue: string, id: int}>
     */
    private function suggestPersonnel(string $query, int $limit): array
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return [];
        }

        return User::query()
            ->active()
            ->where(function ($q) use ($query) {
                $q->where('full_name', 'like', "%{$query}%")
                    ->orWhere('user_code', 'like', "%{$query}%")
                    ->orWhere('uname', 'like', "%{$query}%");
            })
            ->orderBy('full_name')
            ->limit($limit)
            ->get(['id', 'full_name', 'user_code', 'uname'])
            ->map(function (User $user) {
                $name = trim((string) ($user->full_name ?: $user->uname ?: $user->user_code));
                $code = trim((string) ($user->user_code ?? ''));
                $display = $code !== '' && $code !== $name ? $name.' ('.$code.')' : $name;

                return [
                    'type' => 'personnel',
                    'category' => 'พนักงาน',
                    'displayText' => $display !== '' ? $display : '—',
                    'searchValue' => $name !== '' ? $name : $code,
                    'id' => (int) $user->id,
                ];
            })
            ->filter(fn (array $row) => $row['searchValue'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, category: string, displayText: string, searchValue: string, id: int}>
     */
    private function suggestCars(string $query, int $limit): array
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return [];
        }

        return Car::query()
            ->active()
            ->excludingSentinel()
            ->where('car_no', 'like', "%{$query}%")
            ->orderBy('car_no')
            ->limit($limit)
            ->get(['id', 'car_no'])
            ->map(fn (Car $car) => [
                'type' => 'car',
                'category' => 'ทะเบียนรถ',
                'displayText' => (string) $car->car_no,
                'searchValue' => (string) $car->car_no,
                'id' => (int) $car->id,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, category: string, displayText: string, searchValue: string, id: int}>
     */
    private function suggestTransactions(string $query, int $limit): array
    {
        $tbl = TransactionTables::allTransactions();
        $rows = DB::table($tbl)
            ->select('id', 'ref_no')
            ->where('inactive', 0)
            ->where(function ($q) use ($query) {
                $q->where('ref_no', 'like', "%{$query}%")
                    ->orWhere('id', 'like', "%{$query}%");
                $driver = DB::connection()->getDriverName();
                if ($driver === 'sqlite') {
                    $q->orWhereRaw("printf('TN-%08d', id) LIKE ?", ["%{$query}%"]);
                } else {
                    $q->orWhereRaw("CONCAT('TN-', LPAD(id, 8, '0')) LIKE ?", ["%{$query}%"]);
                }
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($transaction) => [
            'type' => 'transaction',
            'category' => 'รหัสรายการ',
            'displayText' => TransactionRefNo::display($transaction->ref_no, $transaction->id),
            'searchValue' => TransactionRefNo::display($transaction->ref_no, $transaction->id),
            'id' => (int) $transaction->id,
        ])->values()->all();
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
    public function indexStats(Request $request, string $startDate, string $endDate, ?User $user = null): array
    {
        $indexTable = $this->resolveIndexTable($request, $startDate, $endDate);
        $unifiedTable = TransactionTables::allTransactions();
        $today = now()->format('Y-m-d');

        $countsQuery = $this->tableAlias($indexTable, 't');
        $this->applyIndexFilters($countsQuery, $request, $startDate, $endDate, 't', true, true);
        $this->applyWorkRouteScope($countsQuery, $user);

        $counts = $countsQuery->selectRaw('
            SUM(CASE WHEN t.inactive = 0 THEN 1 ELSE 0 END) as total_active,
            SUM(CASE WHEN t.inactive = 0 AND t.doc_date > ? THEN 1 ELSE 0 END) as scheduled,
            SUM(CASE WHEN t.inactive = 0 AND t.checked_in_at IS NULL AND t.departure_started_at IS NULL AND t.completed_at IS NULL AND t.doc_date = ? THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN t.inactive = 0 AND t.completed_at IS NULL AND t.doc_date >= ? AND (t.checked_in_at IS NOT NULL OR t.departure_started_at IS NOT NULL) THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN t.inactive = 0 AND t.completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed
        ', [$today, $today, $today])->first();

        $overdueQuery = $this->tableAlias($unifiedTable, 't');
        $this->applyIndexFilters($overdueQuery, $request, $startDate, $endDate, 't', false, true);
        $this->applyWorkRouteScope($overdueQuery, $user);
        $overdue = (int) $overdueQuery
            ->where('t.inactive', 0)
            ->whereNull('t.completed_at')
            ->whereNull('t.backlog_resolved_at')
            ->where('t.doc_date', '<', $today)
            ->count();

        $totalActive = (int) ($counts->total_active ?? 0);
        $subtitle = $startDate === $endDate
            ? Carbon::parse($startDate)->format('d/m/Y')
            : Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');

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

    private function orWhereRefNoCodeMatchesSearch(Builder $query, string $search, string $alias): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $query->orWhereRaw("printf('TN-%08d', {$alias}.id) LIKE ?", ["%{$search}%"]);

            return;
        }

        $query->orWhereRaw("CONCAT('TN-', LPAD({$alias}.id, 8, '0')) LIKE ?", ["%{$search}%"]);
    }

    /**
     * ค้นหาคนขับ / พนักงานเก็บขน (หัวรายการ + tb_transaction_worker)
     */
    private function orWherePersonnelMatchesSearch(Builder $query, string $search, string $alias): void
    {
        $userMatch = function ($sub, string $userAlias) use ($search): void {
            $sub->where(function ($uq) use ($search, $userAlias) {
                $uq->where($userAlias.'.full_name', 'like', "%{$search}%")
                    ->orWhere($userAlias.'.user_code', 'like', "%{$search}%")
                    ->orWhere($userAlias.'.uname', 'like', "%{$search}%");
            });
        };

        if (SchemaCache::hasColumn('tb_transaction', 'driver_id')) {
            $query->orWhereExists(function ($sub) use ($alias, $userMatch) {
                $sub->selectRaw('1')
                    ->from('tb_user as u_drv')
                    ->whereColumn('u_drv.id', $alias.'.driver_id');
                $userMatch($sub, 'u_drv');
            });
        }

        for ($seq = 1; $seq <= 5; $seq++) {
            $col = 'worker_id'.$seq;
            if (! SchemaCache::hasColumn('tb_transaction', $col)) {
                continue;
            }
            $query->orWhereExists(function ($sub) use ($alias, $col, $userMatch) {
                $sub->selectRaw('1')
                    ->from('tb_user as u_w')
                    ->whereColumn('u_w.id', $alias.'.'.$col);
                $userMatch($sub, 'u_w');
            });
        }

        if (SchemaCache::hasTable('tb_transaction_worker')) {
            $query->orWhereExists(function ($sub) use ($alias, $userMatch) {
                $sub->selectRaw('1')
                    ->from('tb_transaction_worker as tw')
                    ->join('tb_user as u_tw', 'u_tw.id', '=', 'tw.user_id')
                    ->whereColumn('tw.transaction_id', $alias.'.id')
                    ->where('tw.inactive', 0);
                $userMatch($sub, 'u_tw');
            });
        }
    }

    private function orWhereCarMatchesSearch(Builder $query, string $search, string $alias): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'car_id') || ! SchemaCache::hasTable('tb_car')) {
            return;
        }

        $query->orWhereExists(function ($sub) use ($search, $alias) {
            $sub->selectRaw('1')
                ->from('tb_car as c2')
                ->whereColumn('c2.id', $alias.'.car_id')
                ->where('c2.car_no', 'like', "%{$search}%");
        });
    }

    /**
     * @return list<string>
     */
    private function routeLabelEagerLoads(): array
    {
        $with = ['parentZone:id,parent_zone_name,parent_zone_code'];
        if (SchemaCache::hasTable('tb_parent_zone_thailand_province')
            && SchemaCache::hasTable('tb_thailand_province')) {
            $with[] = 'thailandProvinces:id,name_th';
        }

        return $with;
    }
}
