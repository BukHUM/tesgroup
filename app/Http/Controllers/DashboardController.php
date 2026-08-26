<?php

namespace App\Http\Controllers;

use App\Models\Dashboard;
use App\Models\User;
use App\Services\Dashboard\DashboardAccessResolver;
use App\Services\Dashboard\DashboardDefaultService;
use App\Services\Dashboard\DashboardExecutiveService;
use App\Services\Dashboard\DashboardOperationsService;
use App\Services\Dashboard\DashboardStatsService;
use App\Services\Mobile\MobileDeviceRegistrationRequestService;
use App\Support\OnlineUserStats;
use App\Support\PortalOnlineStats;
use App\Support\TransactionTables;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAccessResolver $access,
        private readonly DashboardStatsService $stats,
        private readonly DashboardOperationsService $operations,
        private readonly DashboardExecutiveService $executive,
        private readonly DashboardDefaultService $defaultDashboard,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $allowed = $this->access->allowedFor($user);
        $active = $this->access->resolveActive($user, $request, $allowed);

        if (! $active) {
            abort(403, 'บัญชีนี้ยังไม่ได้รับมอบแดชบอร์ด — ติดต่อผู้ดูแลระบบ');
        }

        $period = $this->normalizePeriod($request->query('period', 'today'));
        $liveStats = cache()->remember(
            'dashboard_live_user_stats_v1',
            30,
            fn () => self::mergeLiveUserSnapshots(),
        );

        $defaultDashboard = null;
        $filterRouteIds = null;
        if ($active->code === Dashboard::CODE_DEFAULT) {
            $user->loadMissing(['roles', 'workRoutes']);
            $defaultDashboard = $this->defaultDashboard->build($user, $request->query('route_id'));
            $filterRouteIds = $defaultDashboard['filter_route_ids'];
        }

        $stats = $this->loadStats($active, $user, $period, $filterRouteIds);
        if ($defaultDashboard !== null) {
            $stats['vehicles_in_operation'] = $defaultDashboard['vehicles_in_operation'];
        }

        $recentActivities = cache()->remember('dashboard_activities_'.$active->code, 120, fn () => $this->getRecentActivities());
        $alerts = cache()->remember('dashboard_alerts_'.$active->code, 60, fn () => $this->getAlerts());

        $viewData = [
            'dashboard' => $active,
            'allowed_dashboards' => $allowed,
            'can_switch' => $allowed->count() > 1 || $user->isAdmin(),
            'period' => $period,
            'stats' => $stats,
            'default_dashboard' => $defaultDashboard,
            'live_stats' => $liveStats,
            'recent_activities' => $recentActivities,
            'alerts' => $alerts,
            'pending_device_registration_count' => $user->hasWebPermission('users')
                ? app(MobileDeviceRegistrationRequestService::class)->pendingCount()
                : 0,
        ];

        if ($active->code === Dashboard::CODE_EXECUTIVE) {
            $viewData['executive'] = cache()->remember(
                'dashboard_executive_'.$period.'_'.now()->format('Y-m-d'),
                60,
                fn () => $this->executive->build($period),
            );
        }

        if ($active->code === Dashboard::CODE_ADMIN) {
            $viewData['admin_routes'] = cache()->remember(
                'dashboard_admin_routes_'.now()->format('Y-m-d'),
                60,
                fn () => $this->operations->routePanels($user, true),
            );
        }

        return view('dashboard.index', $viewData);
    }

    public function setView(Request $request): RedirectResponse
    {
        $request->validate([
            'dashboard' => ['required', 'string', 'max:50'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $code = (string) $request->input('dashboard');

        if (! $this->access->canAccess($user, $code)) {
            abort(403);
        }

        $this->access->persistPreview($user, $code);

        return redirect()->route('dashboard', array_filter([
            'period' => $request->input('period'),
            'route_id' => $request->input('route_id'),
        ], fn ($v) => $v !== null && $v !== ''));
    }

    public function onlineUsers(): JsonResponse
    {
        return response()->json(self::mergeLiveUserSnapshots());
    }

    public function onlineUsersDetail(Request $request): View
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
    private function loadStats(Dashboard $dashboard, User $user, string $period, ?array $routeIds = null): array
    {
        $cacheKey = 'dashboard_stats_'.$dashboard->code.'_'.$period.'_'.now()->format('Y-m-d').'_'.md5(json_encode($routeIds));
        $all = cache()->remember($cacheKey, 300, fn () => $this->stats->allPeriods($routeIds));

        $periodStats = $all[$period] ?? $this->stats->forPeriod($period, $routeIds);

        return array_merge($all, $periodStats);
    }

    private function normalizePeriod(string $period): string
    {
        return in_array($period, ['today', 'week', 'month', 'year', 'all'], true) ? $period : 'today';
    }

    /**
     * @return array<string, mixed>
     */
    private static function mergeLiveUserSnapshots(): array
    {
        return array_merge(OnlineUserStats::snapshot(), PortalOnlineStats::snapshot());
    }

    /**
     * @return list<array<string, string>>
     */
    private function getRecentActivities(): array
    {
        $activities = [];
        $recentTransactions = DB::table(TransactionTables::allTransactions().' as t')
            ->select([
                't.id', 't.qty', 't.doc_date', 't.completed_at', 't.checked_in_at',
                't.hospital_checked_out_at', 't.departure_started_at', 't.updated_at',
                'h.hospital_name', 'w.waste_name',
            ])
            ->leftJoin('tb_hospital as h', 't.hospital_id', '=', 'h.id')
            ->leftJoin('tb_waste_type as w', 't.waste_type_id', '=', 'w.id')
            ->where('t.inactive', 0)
            ->where('t.updated_at', '>=', now()->subDays(7))
            ->orderByDesc('t.updated_at')
            ->limit(10)
            ->get();

        foreach ($recentTransactions as $transaction) {
            $status = $this->getTransactionStatus($transaction);
            $activities[] = [
                'description' => $status['description'],
                'details' => "น้ำหนัก: {$transaction->qty} กก. • ".
                    ($status['type'] === 'completed'
                        ? Carbon::parse($transaction->updated_at)->diffForHumans()
                        : $transaction->doc_date),
                'icon' => $status['icon'],
                'color' => $status['color'],
            ];
        }

        return array_slice($activities, 0, 10);
    }

    /**
     * @return array{type: string, description: string, icon: string, color: string}
     */
    private function getTransactionStatus(object $transaction): array
    {
        if ($transaction->completed_at) {
            return [
                'type' => 'completed',
                'description' => "ขนส่ง{$transaction->waste_name}จาก {$transaction->hospital_name} เสร็จสิ้น (ศูนย์กำจัด)",
                'icon' => 'check-circle',
                'color' => 'green',
            ];
        }
        if ($transaction->hospital_checked_out_at) {
            return [
                'type' => 'en_route_factory',
                'description' => "กำลังส่ง{$transaction->waste_name}จาก {$transaction->hospital_name} ไปศูนย์กำจัด",
                'icon' => 'truck',
                'color' => 'orange',
            ];
        }
        if ($transaction->checked_in_at || $transaction->departure_started_at) {
            return [
                'type' => 'in_progress',
                'description' => "กำลังดำเนินการ{$transaction->waste_name}ที่ {$transaction->hospital_name}",
                'icon' => 'truck',
                'color' => 'blue',
            ];
        }
        if ($transaction->doc_date < now()->format('Y-m-d')) {
            return [
                'type' => 'overdue',
                'description' => "คงค้าง: {$transaction->waste_name}จาก {$transaction->hospital_name}",
                'icon' => 'exclamation-triangle',
                'color' => 'yellow',
            ];
        }

        return [
            'type' => 'pending',
            'description' => "รอดำเนินการ{$transaction->waste_name}จาก {$transaction->hospital_name}",
            'icon' => 'clock',
            'color' => 'gray',
        ];
    }

    /**
     * @return list<string>
     */
    private function getAlerts(): array
    {
        $alerts = [];
        $today = now()->format('Y-m-d');
        $table = TransactionTables::allTransactions();

        $alertStats = DB::table($table)
            ->selectRaw("
                SUM(CASE WHEN doc_date < ? AND completed_at IS NULL THEN 1 ELSE 0 END) as overdue_count,
                SUM(CASE WHEN doc_date = ? AND completed_at IS NULL AND hospital_checked_out_at IS NULL
                    AND departure_started_at IS NULL AND checked_in_at IS NULL THEN 1 ELSE 0 END) as pending_count,
                SUM(CASE WHEN doc_date = ? THEN 1 ELSE 0 END) as today_total,
                SUM(CASE WHEN doc_date = ? AND completed_at IS NOT NULL THEN 1 ELSE 0 END) as today_completed
            ", [$today, $today, $today, $today])
            ->where('inactive', 0)
            ->first();

        if (($alertStats->overdue_count ?? 0) > 0) {
            $alerts[] = "มีรายการขนส่งคงค้าง {$alertStats->overdue_count} รายการ ต้องเร่งดำเนินการ";
        }
        if (($alertStats->pending_count ?? 0) > 20) {
            $alerts[] = "มีรายการรอดำเนินการวันนี้จำนวนมาก ({$alertStats->pending_count} รายการ)";
        }
        if (($alertStats->today_total ?? 0) > 0) {
            $completionRate = ($alertStats->today_completed / $alertStats->today_total) * 100;
            if ($completionRate < 50) {
                $alerts[] = 'อัตราเสร็จสิ้นวันนี้ต่ำ ('.round($completionRate).'%)';
            }
        }

        return $alerts;
    }

    public function clearCache(): JsonResponse
    {
        $prefixes = ['dashboard_stats_', 'dashboard_activities_', 'dashboard_alerts_', 'dashboard_executive_', 'dashboard_admin_routes_'];
        foreach ($prefixes as $prefix) {
            cache()->forget($prefix.now()->format('Y-m-d'));
        }

        return response()->json(['success' => true, 'message' => 'Dashboard cache cleared successfully']);
    }
}
