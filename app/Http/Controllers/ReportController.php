<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\TransactionArchive;
use App\Models\User;
use App\Models\WasteType;
use App\Services\Reports\CheckInLocationReportService;
use App\Services\Reports\ReportFilterOptionsService;
use App\Services\Reports\ReportsHubService;
use App\Services\TransactionPerformanceService;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    /**
     * Display reports index page
     */
    public function index(ReportsHubService $hub)
    {
        $dashboard = $hub->executiveSnapshot();
        $catalog = $hub->catalog();
        $categories = collect($catalog)
            ->groupBy('category')
            ->map(fn ($items, $name) => [
                'name' => $name,
                'key' => $items->first()['category_key'] ?? 'other',
                'items' => $items->values()->all(),
            ])
            ->values()
            ->all();

        return view('reports.index', compact('dashboard', 'catalog', 'categories'));
    }

    /** AJAX: ตัวเลือกฟิลเตอร์รายงานตามช่วงวันที่ / สายงาน */
    public function filterOptions(Request $request, ReportFilterOptionsService $service): JsonResponse
    {
        $dateFrom = Carbon::parse($request->input('date_from', now()->subDays(30)->toDateString()))->toDateString();
        $dateTo = Carbon::parse($request->input('date_to', now()->toDateString()))->toDateString();
        if ($dateTo < $dateFrom) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        return response()->json(
            $service->options($dateFrom, $dateTo, (int) $request->input('route_id', 0))
        );
    }

    /**
     * Generate daily transaction report
     */
    public function dailyReport(Request $request)
    {
        $date = $request->get('date', Carbon::today()->format('Y-m-d'));
        $hospitalId = $request->get('hospital_id');
        $factoryId = $request->get('factory_id');
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $txTable = $this->resolveReportTransactionTable($date, $date);

        $query = DB::table($txTable.' as t')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->leftJoin('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->leftJoin('tb_user as u', 't.driver_id', '=', 'u.id')
            ->where('t.doc_date', $date)
            ->where('t.inactive', 0)
            ->when($hospitalId, fn ($q) => $q->where('t.hospital_id', $hospitalId))
            ->when($factoryId, fn ($q) => $q->where('t.factory_id', $factoryId))
            ->select([
                't.id',
                't.ref_no',
                't.doc_date',
                't.qty',
                't.time_in',
                't.time_out',
                'h.hospital_name',
                'f.full_name as factory_name',
                'w.waste_name',
                'u.full_name as driver_name',
            ])
            ->orderBy('t.time_in');

        $transactions = $query->paginate($perPage)->appends($request->query());

        $hub = app(ReportsHubService::class);

        return view('reports.daily', [
            'transactions' => $transactions,
            'stats' => [],
            'date' => $date,
            'hospitalId' => $hospitalId,
            'factoryId' => $factoryId,
            'perPage' => $perPage,
            'catalog' => $hub->catalog(),
            'activeReportId' => $hub->activeCatalogId(page: 'daily'),
            ...$this->cachedReportFilterLists(),
        ]);
    }

    /**
     * Generate monthly transaction report
     */
    public function monthlyReport(Request $request)
    {
        $year = $request->get('year', Carbon::now()->year);
        $month = $request->get('month', Carbon::now()->month);
        $hospitalId = $request->get('hospital_id');
        $factoryId = $request->get('factory_id');
        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $startDate = Carbon::create($year, $month, 1)->startOfMonth()->toDateString();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth()->toDateString();

        $txTable = $this->resolveReportTransactionTable($startDate, $endDate);

        $query = DB::table($txTable.' as t')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->leftJoin('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->leftJoin('tb_user as u', 't.driver_id', '=', 'u.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->when($hospitalId, fn ($q) => $q->where('t.hospital_id', $hospitalId))
            ->when($factoryId, fn ($q) => $q->where('t.factory_id', $factoryId))
            ->select([
                't.id',
                't.ref_no',
                't.doc_date',
                't.qty',
                't.time_in',
                't.time_out',
                'h.hospital_name',
                'f.full_name as factory_name',
                'w.waste_name',
                'u.full_name as driver_name',
            ])
            ->orderBy('t.doc_date', 'desc')
            ->orderBy('t.time_in', 'asc');

        $transactions = $query->paginate($perPage)->appends($request->query());
        $stats = $this->calculateMonthlyStats($startDate, $endDate, $hospitalId, $factoryId);

        $hub = app(ReportsHubService::class);

        return view('reports.monthly', [
            'transactions' => $transactions,
            'stats' => $stats,
            'year' => $year,
            'month' => $month,
            'hospitalId' => $hospitalId,
            'factoryId' => $factoryId,
            'perPage' => $perPage,
            'catalog' => $hub->catalog(),
            'activeReportId' => $hub->activeCatalogId(page: 'monthly'),
            ...$this->cachedReportFilterLists(),
        ]);
    }

    /**
     * Cached hospital/factory options for report filter dropdowns (avoid querying in Blade).
     *
     * @return array{hospitals: \Illuminate\Support\Collection, factories: \Illuminate\Support\Collection}
     */
    private function cachedReportFilterLists(): array
    {
        $perf = app(TransactionPerformanceService::class);

        return [
            'hospitals' => $perf->getHospitals(),
            'factories' => $perf->getFactories(),
        ];
    }

    private function resolveReportTransactionTable(string $dateFrom, string $dateTo): string
    {
        if (! config('transaction.unified_query.prefer_live_table', true)) {
            return TransactionTables::allTransactions();
        }
        if (! TransactionTables::hasTransactionArchive()) {
            return TransactionTables::liveTransactions();
        }
        $days = max(1, (int) config('transaction.unified_query.live_only_within_days', 120));
        $cutoff = now()->subDays($days)->format('Y-m-d');
        if ($dateFrom >= $cutoff && $dateTo >= $cutoff) {
            return TransactionTables::liveTransactions();
        }

        return TransactionTables::allTransactions();
    }

    /**
     * Generate waste type distribution report
     */
    public function wasteTypeReport(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfMonth()->format('Y-m-d'));
        $hospitalId = $request->get('hospital_id');
        $factoryId = $request->get('factory_id');

        $txTable = TransactionTables::allTransactions();

        // Get waste type distribution with performance optimization
        $wasteTypeStats = DB::table($txTable.' as t')
            ->join('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->when($hospitalId, function($query) use ($hospitalId) {
                return $query->where('t.hospital_id', $hospitalId);
            })
            ->when($factoryId, function($query) use ($factoryId) {
                return $query->where('t.factory_id', $factoryId);
            })
            ->select([
                'w.id',
                'w.waste_name',
                DB::raw('COUNT(t.id) as transaction_count'),
                DB::raw('SUM(t.qty) as total_qty'),
                DB::raw('AVG(t.qty) as avg_qty'),
                DB::raw('MIN(t.qty) as min_qty'),
                DB::raw('MAX(t.qty) as max_qty')
            ])
            ->groupBy('w.id', 'w.waste_name')
            ->orderBy('transaction_count', 'desc')
            ->get();

        // Get hospital-wise distribution
        $hospitalStats = DB::table($txTable.' as t')
            ->join('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->join('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->when($hospitalId, function($query) use ($hospitalId) {
                return $query->where('t.hospital_id', $hospitalId);
            })
            ->when($factoryId, function($query) use ($factoryId) {
                return $query->where('t.factory_id', $factoryId);
            })
            ->select([
                'h.hospital_name',
                'w.waste_name',
                DB::raw('COUNT(t.id) as transaction_count'),
                DB::raw('SUM(t.qty) as total_qty')
            ])
            ->groupBy('h.hospital_name', 'w.waste_name')
            ->orderBy('transaction_count', 'desc')
            ->get();

        return view('reports.waste-type', array_merge(
            compact('wasteTypeStats', 'hospitalStats', 'startDate', 'endDate', 'hospitalId', 'factoryId'),
            $this->cachedReportFilterLists(),
        ));
    }

    /**
     * Generate performance report with detailed analytics
     */
    public function performanceReport(Request $request)
    {
        $startDate = $request->get('start_date', Carbon::now()->subMonths(3)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->format('Y-m-d'));
        $hospitalId = $request->get('hospital_id');
        $factoryId = $request->get('factory_id');

        // Performance metrics
        $performanceMetrics = $this->calculatePerformanceMetrics($startDate, $endDate, $hospitalId, $factoryId);

        $txTable = TransactionTables::allTransactions();

        // Daily trends
        $dailyTrends = DB::table($txTable)
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->where('inactive', 0)
            ->when($hospitalId, function($query) use ($hospitalId) {
                return $query->where('hospital_id', $hospitalId);
            })
            ->when($factoryId, function($query) use ($factoryId) {
                return $query->where('factory_id', $factoryId);
            })
            ->select([
                DB::raw('DATE(doc_date) as date'),
                DB::raw('COUNT(*) as total_transactions'),
                DB::raw('SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed'),
                DB::raw('SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress'),
                DB::raw('SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending'),
                DB::raw('AVG(CASE WHEN time_in IS NOT NULL AND time_out IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, CONCAT(doc_date, " ", time_in), CONCAT(doc_date, " ", time_out)) ELSE NULL END) as avg_duration_minutes')
            ])
            ->groupBy(DB::raw('DATE(doc_date)'))
            ->orderBy('date', 'asc')
            ->get();

        // Hospital performance
        $hospitalPerformance = DB::table($txTable.' as t')
            ->join('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->when($hospitalId, function($query) use ($hospitalId) {
                return $query->where('t.hospital_id', $hospitalId);
            })
            ->when($factoryId, function($query) use ($factoryId) {
                return $query->where('t.factory_id', $factoryId);
            })
            ->select([
                'h.hospital_name',
                DB::raw('COUNT(t.id) as total_transactions'),
                DB::raw('SUM(CASE WHEN t.time_out IS NOT NULL THEN 1 ELSE 0 END) as completed'),
                DB::raw('ROUND(SUM(CASE WHEN t.time_out IS NOT NULL THEN 1 ELSE 0 END) * 100.0 / COUNT(t.id), 2) as completion_rate'),
                DB::raw('AVG(CASE WHEN t.time_in IS NOT NULL AND t.time_out IS NOT NULL THEN TIMESTAMPDIFF(MINUTE, CONCAT(t.doc_date, " ", t.time_in), CONCAT(t.doc_date, " ", t.time_out)) ELSE NULL END) as avg_duration_minutes')
            ])
            ->groupBy('h.hospital_name')
            ->orderBy('completion_rate', 'desc')
            ->get();

        return view('reports.performance', array_merge(
            compact('performanceMetrics', 'dailyTrends', 'hospitalPerformance', 'startDate', 'endDate', 'hospitalId', 'factoryId'),
            $this->cachedReportFilterLists(),
        ));
    }

    /**
     * รายงานพิกัดเช็คอินเริ่มงาน vs โรงกำจัดที่เลือก
     */
    public function checkinLocationReport(Request $request, CheckInLocationReportService $service)
    {
        $dateFrom = $request->input('date_from', Carbon::today()->format('Y-m-d'));
        $dateTo = $request->input('date_to', $dateFrom);
        $factoryId = $request->input('factory_id');
        $routeId = $request->input('route_id');
        $checkinType = $request->input('checkin_type', '');

        $rows = $service->rows($request);
        $stats = $service->summarize($rows);

        $factories = Factory::active()->orderBy('shot_name')->get(['id', 'shot_name', 'full_name']);
        $routes = ParentZone::query()->routes()->active()->orderBy('parent_zone_code')->get();

        $hub = app(ReportsHubService::class);

        return view('reports.checkin-location', [
            'rows' => $rows,
            'stats' => $stats,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'factoryId' => $factoryId,
            'routeId' => $routeId,
            'checkinType' => $checkinType,
            'factories' => $factories,
            'routes' => $routes,
            'catalog' => $hub->catalog(),
            'activeReportId' => $hub->activeCatalogId(page: 'checkin'),
        ]);
    }

    /**
     * Export report to CSV
     */
    public function exportReport(Request $request)
    {
        $reportType = $request->get('type');
        $params = $request->except(['type', '_token']);

        switch ($reportType) {
            case 'daily':
                return $this->exportDailyReport($params);
            case 'monthly':
                return $this->exportMonthlyReport($params);
            case 'waste_type':
                return $this->exportWasteTypeReport($params);
            case 'performance':
                return $this->exportPerformanceReport($params);
            case 'checkin_location':
                return $this->exportCheckinLocationReport($params);
            default:
                return redirect()->back()->with('error', 'ประเภทรายงานไม่ถูกต้อง');
        }
    }

    /**
     * Calculate transaction statistics
     */
    private function calculateTransactionStats($transactions)
    {
        return [
            'total' => $transactions->count(),
            'pending' => $transactions->where('checked_in_at', null)->where('time_out', null)->count(),
            'in_progress' => $transactions->where('checked_in_at', '!=', null)->where('time_out', null)->count(),
            'completed' => $transactions->where('time_out', '!=', null)->count(),
            'total_qty' => $transactions->sum('qty'),
            'avg_qty' => $transactions->avg('qty'),
            'hospitals_count' => $transactions->pluck('hospital_id')->unique()->count(),
            'factories_count' => $transactions->pluck('factory_id')->unique()->count(),
        ];
    }

    /**
     * Calculate monthly statistics
     */
    private function calculateMonthlyStats($startDate, $endDate, $hospitalId = null, $factoryId = null)
    {
        $tx = TransactionTables::allTransactions();
        $base = DB::table($tx)
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->where('inactive', 0);

        if ($hospitalId) {
            $base->where('hospital_id', $hospitalId);
        }

        if ($factoryId) {
            $base->where('factory_id', $factoryId);
        }

        $totalCount = (clone $base)->count();
        $completedCount = (clone $base)->whereNotNull('time_out')->count();

        return [
            'total_transactions' => $totalCount,
            'total_qty' => (clone $base)->sum('qty'),
            'avg_qty_per_transaction' => (clone $base)->avg('qty'),
            'completed_transactions' => $completedCount,
            'completion_rate' => $totalCount > 0 ? round($completedCount * 100.0 / $totalCount, 2) : 0,
            'unique_hospitals' => (clone $base)->distinct('hospital_id')->count('hospital_id'),
            'unique_factories' => (clone $base)->distinct('factory_id')->count('factory_id'),
        ];
    }

    /**
     * Calculate performance metrics
     */
    private function calculatePerformanceMetrics($startDate, $endDate, $hospitalId = null, $factoryId = null)
    {
        $tx = TransactionTables::allTransactions();
        $base = DB::table($tx)
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->where('inactive', 0);

        if ($hospitalId) {
            $base->where('hospital_id', $hospitalId);
        }

        if ($factoryId) {
            $base->where('factory_id', $factoryId);
        }

        $total = (clone $base)->count();
        $completed = (clone $base)->whereNotNull('time_out')->count();

        return [
            'total_transactions' => $total,
            'completed_transactions' => $completed,
            'completion_rate' => $total > 0 ? round($completed * 100.0 / $total, 2) : 0,
            'avg_duration_hours' => (clone $base)->whereNotNull('time_in')->whereNotNull('time_out')
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, CONCAT(doc_date, " ", time_in), CONCAT(doc_date, " ", time_out))) as avg_hours')
                ->value('avg_hours'),
            'total_qty' => (clone $base)->sum('qty'),
            'avg_qty_per_transaction' => (clone $base)->avg('qty'),
        ];
    }

    /**
     * Export daily report to CSV
     */
    private function exportDailyReport($params)
    {
        $date = $params['date'] ?? Carbon::today()->format('Y-m-d');
        
        $with = ['hospital', 'factory', 'wasteType', 'driver', 'car'];
        $transactions = Transaction::with($with)
            ->whereDate('doc_date', $date)
            ->where('inactive', 0)
            ->get()
            ->concat(
                TransactionArchive::with($with)
                    ->whereDate('doc_date', $date)
                    ->where('inactive', 0)
                    ->get()
            )->sortByDesc('doc_date')->values();

        $filename = 'daily_report_' . $date . '.csv';
        
        return $this->generateCSV($transactions, $filename, 'daily');
    }

    /**
     * Export monthly report to CSV
     */
    private function exportMonthlyReport($params)
    {
        $year = $params['year'] ?? Carbon::now()->year;
        $month = $params['month'] ?? Carbon::now()->month;
        
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth();

        $with = ['hospital', 'factory', 'wasteType', 'driver', 'car'];
        $transactions = Transaction::with($with)
            ->whereBetween('doc_date', [$startDate, $endDate])
            ->where('inactive', 0)
            ->get()
            ->concat(
                TransactionArchive::with($with)
                    ->whereBetween('doc_date', [$startDate, $endDate])
                    ->where('inactive', 0)
                    ->get()
            )->sortByDesc('doc_date')->values();

        $filename = 'monthly_report_' . $year . '_' . str_pad($month, 2, '0', STR_PAD_LEFT) . '.csv';
        
        return $this->generateCSV($transactions, $filename, 'monthly');
    }

    /**
     * Export waste type report to CSV
     */
    private function exportWasteTypeReport($params)
    {
        $startDate = $params['start_date'] ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $endDate = $params['end_date'] ?? Carbon::now()->endOfMonth()->format('Y-m-d');

        $txTable = TransactionTables::allTransactions();

        $wasteTypeStats = DB::table($txTable.' as t')
            ->join('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->select([
                'w.waste_name',
                DB::raw('COUNT(t.id) as transaction_count'),
                DB::raw('SUM(t.qty) as total_qty'),
                DB::raw('AVG(t.qty) as avg_qty')
            ])
            ->groupBy('w.id', 'w.waste_name')
            ->orderBy('transaction_count', 'desc')
            ->get();

        $filename = 'waste_type_report_' . $startDate . '_to_' . $endDate . '.csv';
        
        return $this->generateCSV($wasteTypeStats, $filename, 'waste_type');
    }

    /**
     * Export performance report to CSV
     */
    private function exportPerformanceReport($params)
    {
        $startDate = $params['start_date'] ?? Carbon::now()->subMonths(3)->format('Y-m-d');
        $endDate = $params['end_date'] ?? Carbon::now()->format('Y-m-d');

        $txTable = TransactionTables::allTransactions();

        $performanceData = DB::table($txTable.' as t')
            ->join('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->whereBetween('t.doc_date', [$startDate, $endDate])
            ->where('t.inactive', 0)
            ->select([
                'h.hospital_name',
                DB::raw('COUNT(t.id) as total_transactions'),
                DB::raw('SUM(CASE WHEN t.time_out IS NOT NULL THEN 1 ELSE 0 END) as completed'),
                DB::raw('ROUND(SUM(CASE WHEN t.time_out IS NOT NULL THEN 1 ELSE 0 END) * 100.0 / COUNT(t.id), 2) as completion_rate'),
                DB::raw('SUM(t.qty) as total_qty')
            ])
            ->groupBy('h.hospital_name')
            ->orderBy('completion_rate', 'desc')
            ->get();

        $filename = 'performance_report_' . $startDate . '_to_' . $endDate . '.csv';
        
        return $this->generateCSV($performanceData, $filename, 'performance');
    }

    private function exportCheckinLocationReport(array $params)
    {
        $request = new Request($params);
        $rows = app(CheckInLocationReportService::class)->rows($request);
        $filename = 'checkin_location_'
            .$request->input('date_from', now()->toDateString())
            .'_to_'
            .$request->input('date_to', now()->toDateString())
            .'.csv';

        return $this->generateCSV($rows, $filename, 'checkin_location');
    }

    /**
     * Generate CSV file
     */
    private function generateCSV($data, $filename, $type)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($data, $type) {
            $file = fopen('php://output', 'w');
            
            // Add BOM for UTF-8
            fwrite($file, "\xEF\xBB\xBF");

            switch ($type) {
                case 'daily':
                case 'monthly':
                    fputcsv($file, [
                        'รหัสรายการ', 'วันที่', 'โรงพยาบาล', 'โรงงาน', 'ประเภทขยะ', 
                        'คนขับรถ', 'รถ', 'จำนวนรายการ', 'เวลาเข้า', 'เวลาออก', 'สถานะ'
                    ]);
                    foreach ($data as $transaction) {
                        fputcsv($file, [
                            $transaction->display_ref_no,
                            $transaction->doc_date->format('d/m/Y'),
                            $transaction->hospital->hospital_name ?? 'ไม่ระบุ',
                            $transaction->factory?->full_name ?? 'ไม่ระบุ',
                            $transaction->wasteType->waste_name ?? 'ไม่ระบุ',
                            $transaction->driver->full_name ?? 'ไม่ระบุ',
                            $transaction->car->car_no ?? 'ไม่ระบุ',
                            $transaction->qty,
                            $transaction->time_in ?? '-',
                            $transaction->time_out ?? '-',
                            $transaction->time_out ? 'เสร็จสิ้น' : ($transaction->checked_in_at ? 'กำลังดำเนินการ' : 'รอการดำเนินการ')
                        ]);
                    }
                    break;
                    
                case 'waste_type':
                    fputcsv($file, ['ประเภทขยะ', 'จำนวนรายการ', 'จำนวนรวม', 'ค่าเฉลี่ย']);
                    foreach ($data as $stat) {
                        fputcsv($file, [
                            $stat->waste_name,
                            $stat->transaction_count,
                            $stat->total_qty,
                            round($stat->avg_qty, 2)
                        ]);
                    }
                    break;
                    
                case 'performance':
                    fputcsv($file, ['โรงพยาบาล', 'จำนวนรายการทั้งหมด', 'เสร็จสิ้น', 'อัตราความสำเร็จ (%)', 'จำนวนรวม']);
                    foreach ($data as $stat) {
                        fputcsv($file, [
                            $stat->hospital_name,
                            $stat->total_transactions,
                            $stat->completed,
                            $stat->completion_rate,
                            $stat->total_qty
                        ]);
                    }
                    break;

                case 'checkin_location':
                    fputcsv($file, [
                        'วันเวลา', 'ประเภท', 'รายการ', 'โรงกำจัด', 'ละติจูด', 'ลองจิจูด',
                        'ระยะจากโรง (กม.)', 'นอกพื้นที่', 'ผู้บันทึก', 'แผนที่',
                    ]);
                    foreach ($data as $row) {
                        fputcsv($file, [
                            $row->checkin_at ?? '',
                            $row->checkin_type ?? '',
                            $row->entity_name ?? '',
                            $row->factory_name ?? '',
                            $row->latitude ?? '',
                            $row->longitude ?? '',
                            $row->distance_km !== null ? number_format((float) $row->distance_km, 2, '.', '') : '',
                            ! empty($row->outside_factory) ? 'ใช่' : 'ไม่',
                            $row->recorded_by_name ?? '',
                            $row->maps_url ?? '',
                        ]);
                    }
                    break;
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
