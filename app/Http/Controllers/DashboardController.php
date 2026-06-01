<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\User;
use App\Support\OnlineUserStats;
use App\Support\PortalOnlineStats;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display the dashboard.
     */
    public function index()
    {
        // Cache dashboard data to reduce repeated heavy aggregates.
        // Keyed by date because many widgets are "today/week/month" based.
        $cacheKey = 'dashboard_stats_'.now()->format('Y-m-d');
        $stats = cache()->remember($cacheKey, 300, fn () => $this->calculateDashboardStats());

        $live_stats = self::mergeLiveUserSnapshots();

        // Get recent activities (cache for 2 minutes)
        $recent_activities = cache()->remember('dashboard_activities', 120, fn () => $this->getRecentActivities());

        // Get alerts (cache for 1 minute)
        $alerts = cache()->remember('dashboard_alerts', 60, fn () => $this->getAlerts());

        return view('dashboard.index', compact('stats', 'recent_activities', 'alerts', 'live_stats'));
    }

    /**
     * ข้อมูลผู้ใช้ออนไลน์สำหรับรีเฟรชบนแดชบอร์ด (polling)
     */
    public function onlineUsers(): JsonResponse
    {
        return response()->json(self::mergeLiveUserSnapshots());
    }

    /**
     * รายละเอียดผู้ใช้ออนไลน์ (เซสชันเว็บ / โทเคนมือถือ)
     */
    public function onlineUsersDetail(Request $request)
    {
        $detail = OnlineUserStats::detail();
        $portalDetail = PortalOnlineStats::detail();
        $snapshot = self::mergeLiveUserSnapshots();
        $focus = in_array($request->query('focus'), ['web', 'mobile', 'portal'], true)
            ? $request->query('focus')
            : null;

        $userIds = $detail['web_sessions']->pluck('user_id')
            ->merge($detail['mobile_tokens']->pluck('user_id'))
            ->unique()
            ->filter()
            ->values();

        $usersById = $userIds->isNotEmpty()
            ? User::whereIn('id', $userIds)->get()->keyBy('id')
            : collect();

        return view('dashboard.online-users-detail', compact('detail', 'portalDetail', 'snapshot', 'focus', 'usersById'));
    }

    /**
     * @return array<string, mixed>
     */
    private static function mergeLiveUserSnapshots(): array
    {
        $staff = OnlineUserStats::snapshot();
        $portal = PortalOnlineStats::snapshot();

        return array_merge($staff, $portal);
    }

    /**
     * Calculate dashboard statistics efficiently
     */
    private function calculateDashboardStats()
    {
        $today = now()->format('Y-m-d');
        $yesterday = now()->subDay()->format('Y-m-d');
        $weekStart = now()->startOfWeek()->format('Y-m-d');
        $monthStart = now()->startOfMonth()->format('Y-m-d');
        $yearStart = now()->startOfYear()->format('Y-m-d');

        // Use single query with conditional aggregation for better performance
        $todayStats = DB::table('tb_transaction')
            ->selectRaw('
                SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_today,
                SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress
            ')
            ->where('doc_date', $today)
            ->where('inactive', 0)
            ->first();

        $weekStats = DB::table('tb_transaction')
            ->selectRaw('
                SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_week,
                SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress_week,
                SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_week,
                SUM(CASE WHEN doc_date < ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as overdue_week
            ', [$weekStart])
            ->where('doc_date', '>=', $weekStart)
            ->where('doc_date', '<=', $today)
            ->where('inactive', 0)
            ->first();

        $monthStats = DB::table('tb_transaction')
            ->selectRaw('
                SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_month,
                SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress_month,
                SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_month,
                SUM(CASE WHEN doc_date < ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as overdue_month
            ', [$monthStart])
            ->where('doc_date', '>=', $monthStart)
            ->where('doc_date', '<=', $today)
            ->where('inactive', 0)
            ->first();

        $yearStats = DB::table('tb_transaction')
            ->selectRaw('
                SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_year,
                SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress_year,
                SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_year,
                SUM(CASE WHEN doc_date < ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as overdue_year
            ', [$yearStart])
            ->where('doc_date', '>=', $yearStart)
            ->where('doc_date', '<=', $today)
            ->where('inactive', 0)
            ->first();

        $txAll = TransactionTables::allTransactions();
        $allStats = DB::table($txAll)
            ->selectRaw('
                SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_all,
                SUM(CASE WHEN checked_in_at IS NOT NULL AND time_out IS NULL THEN 1 ELSE 0 END) as in_progress_all,
                SUM(CASE WHEN checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_all,
                SUM(CASE WHEN doc_date < ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as overdue_all
            ', [$today])
            ->where('inactive', 0)
            ->first();

        // Combine all stats
        $stats = [
            // Today's stats
            'pending_today' => $todayStats->pending_today ?? 0,
            'completed' => $todayStats->completed ?? 0,
            'in_progress' => $todayStats->in_progress ?? 0,
            'overdue' => 0, // วันนี้ไม่มีคงค้าง

            // Week's stats
            'completed_week' => $weekStats->completed_week ?? 0,
            'in_progress_week' => $weekStats->in_progress_week ?? 0,
            'pending_week' => $weekStats->pending_week ?? 0,
            'overdue_week' => $weekStats->overdue_week ?? 0,

            // Month's stats
            'completed_month' => $monthStats->completed_month ?? 0,
            'in_progress_month' => $monthStats->in_progress_month ?? 0,
            'pending_month' => $monthStats->pending_month ?? 0,
            'overdue_month' => $monthStats->overdue_month ?? 0,

            // Year's stats
            'completed_year' => $yearStats->completed_year ?? 0,
            'in_progress_year' => $yearStats->in_progress_year ?? 0,
            'pending_year' => $yearStats->pending_year ?? 0,
            'overdue_year' => $yearStats->overdue_year ?? 0,

            // All time stats
            'completed_all' => $allStats->completed_all ?? 0,
            'in_progress_all' => $allStats->in_progress_all ?? 0,
            'pending_all' => $allStats->pending_all ?? 0,
            'overdue_all' => $allStats->overdue_all ?? 0,
        ];

        // Calculate completion rate for today
        $totalToday = $stats['pending_today'] + $stats['completed'] + $stats['in_progress'];
        $stats['completion_rate'] = $totalToday > 0 ? round(($stats['completed'] / $totalToday) * 100) : 0;

        return $stats;
    }

    /**
     * Get recent activities
     */
    private function getRecentActivities()
    {
        $activities = [];

        // Get recent activities with optimized query
        $recentTransactions = DB::table('tb_transaction as t')
            ->select([
                't.id', 't.qty', 't.doc_date', 't.time_in', 't.time_out', 't.updated_at',
                'h.hospital_name', 'f.full_name as factory_name', 'w.waste_name',
            ])
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_factory as f', 't.factory_id', '=', 'f.id')
            ->leftJoin('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->where('t.inactive', 0)
            ->where('t.updated_at', '>=', now()->subDays(7))
            ->orderBy('t.updated_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($recentTransactions as $transaction) {
            $status = $this->getTransactionStatus($transaction);

            $activities[] = [
                'description' => $status['description'],
                'details' => "น้ำหนัก: {$transaction->qty} กก. • ".
                           ($status['type'] === 'completed' ?
                            Carbon::parse($transaction->updated_at)->diffForHumans() :
                            $transaction->doc_date),
                'icon' => $status['icon'],
                'color' => $status['color'],
            ];
        }

        return array_slice($activities, 0, 10);
    }

    /**
     * Get transaction status and description
     */
    private function getTransactionStatus($transaction)
    {
        if ($transaction->time_out) {
            return [
                'type' => 'completed',
                'description' => "ขนส่ง{$transaction->waste_name}จาก {$transaction->hospital_name} สำเร็จ",
                'icon' => 'check-circle',
                'color' => 'green',
            ];
        } elseif (! empty($transaction->checked_in_at)) {
            return [
                'type' => 'in_progress',
                'description' => "กำลังขนส่ง{$transaction->waste_name}จาก {$transaction->hospital_name}",
                'icon' => 'truck',
                'color' => 'blue',
            ];
        } elseif ($transaction->doc_date < now()->format('Y-m-d')) {
            return [
                'type' => 'overdue',
                'description' => "แจ้งเตือน: {$transaction->waste_name}จาก {$transaction->hospital_name} รอการขนส่ง",
                'icon' => 'exclamation-triangle',
                'color' => 'yellow',
            ];
        } else {
            return [
                'type' => 'pending',
                'description' => "รอการขนส่ง{$transaction->waste_name}จาก {$transaction->hospital_name}",
                'icon' => 'clock',
                'color' => 'gray',
            ];
        }
    }

    /**
     * Get system alerts
     */
    private function getAlerts()
    {
        $alerts = [];
        $today = now()->format('Y-m-d');

        // Use single query for all alert checks
        $alertStats = DB::table('tb_transaction')
            ->selectRaw('
                SUM(CASE WHEN doc_date < ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN doc_date = ? AND checked_in_at IS NULL AND time_out IS NULL THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN doc_date = ? THEN 1 ELSE 0 END) as today_total,
                SUM(CASE WHEN doc_date = ? AND time_out IS NOT NULL THEN 1 ELSE 0 END) as today_completed
            ', [$today, $today, $today, $today])
            ->where('inactive', 0)
            ->first();

        // Check for overdue transactions
        if ($alertStats->overdue_count > 0) {
            $alerts[] = "มีรายการขนส่งที่เกินกำหนด {$alertStats->overdue_count} รายการ ต้องเร่งดำเนินการ";
        }

        // Check for high pending count
        if ($alertStats->pending_count > 20) {
            $alerts[] = "มีรายการขนส่งที่รอการดำเนินการจำนวนมาก ({$alertStats->pending_count} รายการ)";
        }

        // Check for low completion rate
        if ($alertStats->today_total > 0) {
            $completionRate = ($alertStats->today_completed / $alertStats->today_total) * 100;
            if ($completionRate < 50) {
                $alerts[] = 'อัตราการเสร็จสิ้นวันนี้ต่ำ ('.round($completionRate).'%) ต้องเพิ่มประสิทธิภาพ';
            }
        }

        return $alerts;
    }

    /**
     * Clear dashboard cache
     */
    public function clearCache()
    {
        cache()->forget('dashboard_stats_'.now()->format('Y-m-d'));
        cache()->forget('dashboard_activities');
        cache()->forget('dashboard_alerts');

        return response()->json(['success' => true, 'message' => 'Dashboard cache cleared successfully']);
    }
}
