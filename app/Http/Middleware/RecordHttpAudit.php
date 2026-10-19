<?php

namespace App\Http\Middleware;

use App\Support\AuditLogRecorder;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordHttpAudit
{
    /** @var list<string> */
    protected array $skipRoutePatterns = [
        '*.search',
        'dashboard.online-users',
        'dashboard.online-users.detail',
        'users.avatar.show',
        'api.*',
        'hospitals.line-pending-links',
        'hospitals.line-pending-links.hospital',
        'hospitals.geocode-search',
        'hospitals.line-recipients.*',
        'hospitals.line-test-push',
        'hospitals.routes.ajax-store',
        'hospitals.types.ajax-store',
        'settings.backup.create.step',
        'settings.maintenance.archive-transactions-step',
        'feedback.reply',
        'feedback.reply-check',
    ];

    /** @var list<string> */
    protected array $accessRouteNames = [
        'settings.index',
        'settings.maintenance',
        'settings.audit-log',
        'settings.backup',
        'settings.scripts.index',
        'settings.scripts.show',
        'reports.index',
        'reports.daily',
        'reports.monthly',
        'reports.waste-type',
        'reports.performance',
        'roles.members',
        'feedback.admin.index',
        'feedback.mine',
    ];

    /** @var list<string> */
    protected array $exportRouteSuffixes = [
        '.export',
        'parent-zones.regions.export',
        'parent-zones.routes.export',
    ];

    /** @var list<string> */
    protected array $workflowRouteActions = [
        'transactions.request-edit' => 'request_edit',
        'transactions.approve-edit' => 'approve_edit',
        'transactions.complete-edit' => 'complete_edit',
        'transactions.add-detail' => 'transaction_detail_create',
        'transactions.update-detail' => 'transaction_detail_update',
        'transactions.delete-detail' => 'transaction_detail_delete',
        'transactions.add-signature' => 'transaction_signature',
        'users.toggle-status' => 'toggle_status',
        'suppliers.toggle-status' => 'toggle_status',
        'vehicles.toggle-status' => 'toggle_status',
        'dashboard.clear-cache' => 'clear_cache',
        'settings.export-data' => 'export_data',
        'settings.clear-data' => 'clear_data',
        'settings.clear-cache' => 'clear_cache',
        'settings.notifications.legacy' => 'settings_update',
        'settings.notifications.import-env' => 'settings_update',
        'settings.notifications.line' => 'settings_update',
        'settings.notifications.line-test-push' => 'settings_update',
        'settings.notifications.email' => 'settings_update',
        'settings.notifications.email-test' => 'settings_update',
        'settings.notifications.email-test-connection' => 'settings_update',
        'settings.notifications.rules' => 'settings_update',
        'settings.notifications.dispatcher-toggle' => 'settings_update',
        'settings.notifications.rules-preset' => 'settings_update',
        'settings.notifications.delivery-log-retention' => 'settings_update',
        'settings.notifications.in-app-retention' => 'settings_update',
        'my.notification-preferences.update' => 'settings_update',
        'settings.display' => 'settings_update',
        'settings.security' => 'settings_update',
        'settings.security.update' => 'settings_update',
        'settings.maintenance.optimize-clear' => 'optimize_clear',
        'settings.maintenance.clear-logs' => 'clear_logs',
        'settings.maintenance.archive-transactions' => 'archive_transactions',
        'settings.maintenance.archive-transactions-start' => 'archive_transactions',
        'hospitals.contract-document' => 'document_download',
        'tanks.generate-qr' => 'generate_qr',
        'tanks.print-qr' => 'print_qr',
        'printers.generate-qr' => 'generate_qr',
        'printers.print-qr' => 'print_qr',
        'scales.generate-qr' => 'generate_qr',
        'scales.print-qr' => 'print_qr',
        'inverters.generate-qr' => 'generate_qr',
        'inverters.print-qr' => 'print_qr',
        'users.generate-qr' => 'generate_qr',
        'users.rotate-qr' => 'rotate_qr',
        'users.print-qr' => 'print_qr',
        'feedback.store' => 'feedback_create',
        'feedback.admin.update' => 'feedback_update',
        'feedback.attachments.destroy' => 'feedback_attachment_delete',
        'parent-zones.regions.store' => 'region_create',
        'parent-zones.routes.store' => 'route_create',
    ];

    /** @var list<string> */
    protected array $filterQueryKeys = [
        'search', 'status', 'inactive', 'q', 'user_id', 'action', 'date_from', 'date_to',
        'start_date', 'end_date', 'waste_type', 'hospital_id', 'factory_id', 'per_page',
        'type', 'zone_type', 'report_type', 'month', 'year',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! AuditLogRecorder::canRecordHttp()) {
            return;
        }

        if ($response->getStatusCode() >= 400) {
            return;
        }

        $route = $request->route();
        $routeName = $route?->getName();

        if ($routeName === null || $this->shouldSkipRoute($routeName, $request)) {
            return;
        }

        if ($this->isExportRoute($routeName)) {
            AuditLogRecorder::recordExport(
                $this->moduleFromRoute($routeName),
                $this->filterPayload($request)
            );

            return;
        }

        if ($this->logBackupRoute($routeName, $request)) {
            return;
        }

        if (isset($this->workflowRouteActions[$routeName])) {
            AuditLogRecorder::recordWorkflow(
                $this->workflowRouteActions[$routeName],
                $routeName,
                $this->resolveRouteModel($route),
                $this->filterPayload($request)
            );

            return;
        }

        if (str_ends_with($routeName, '.show')) {
            $model = $this->resolveRouteModel($route);
            if ($model instanceof Model) {
                AuditLogRecorder::recordView($model, $routeName);
            }

            return;
        }

        if (in_array($routeName, $this->accessRouteNames, true)) {
            AuditLogRecorder::recordPageAccess($routeName, $this->pageLabel($routeName));
        }
    }

    protected function shouldSkipRoute(string $routeName, Request $request): bool
    {
        if ($request->ajax() && ! $request->routeIs('*.export')) {
            foreach ($this->skipRoutePatterns as $pattern) {
                if ($request->routeIs($pattern)) {
                    return true;
                }
            }
        }

        foreach ($this->skipRoutePatterns as $pattern) {
            if ($request->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }

    protected function isExportRoute(string $routeName): bool
    {
        if ($routeName === 'reports.export') {
            return true;
        }

        foreach ($this->exportRouteSuffixes as $suffix) {
            if (str_ends_with($routeName, $suffix) || $routeName === $suffix) {
                return true;
            }
        }

        return false;
    }

    protected function moduleFromRoute(string $routeName): string
    {
        return match (true) {
            $routeName === 'reports.export' => 'รายงาน',
            str_contains($routeName, 'parent-zones.regions') => 'ภูมิภาค',
            str_contains($routeName, 'parent-zones.routes') => 'สายงาน',
            default => str_replace(['.export', '-'], ['', ' '], explode('.', $routeName)[0] ?? $routeName),
        };
    }

    protected function pageLabel(string $routeName): string
    {
        return match ($routeName) {
            'settings.index' => 'ตั้งค่าระบบ',
            'settings.maintenance' => 'บำรุงรักษาระบบ',
            'settings.audit-log' => 'Audit Log',
            'settings.backup' => 'สำรองข้อมูล',
            'settings.scripts.index' => 'สคริปต์ระบบ',
            'settings.scripts.show' => 'รายละเอียดสคริปต์',
            'reports.index' => 'รายงานภาพรวม',
            'reports.daily' => 'รายงานรายวัน',
            'reports.monthly' => 'รายงานรายเดือน',
            'reports.waste-type' => 'รายงานตามประเภทมูลฝอย',
            'reports.performance' => 'รายงานประสิทธิภาพ',
            'roles.members' => 'สมาชิกในบทบาท',
            'feedback.admin.index' => 'จัดการข้อเสนอแนะ',
            'feedback.mine' => 'ข้อเสนอแนะของฉัน',
            default => $routeName,
        };
    }

    /**
     * @return array<string, mixed>
     */
    protected function filterPayload(Request $request): array
    {
        return AuditLogRecorder::sanitize(
            array_filter($request->only($this->filterQueryKeys), fn ($v) => $v !== null && $v !== '')
        );
    }

    protected function resolveRouteModel($route): ?Model
    {
        if ($route === null) {
            return null;
        }

        foreach ($route->parameters() as $parameter) {
            if ($parameter instanceof Model) {
                return $parameter;
            }
        }

        return null;
    }

    protected function logBackupRoute(string $routeName, Request $request): bool
    {
        if (! str_starts_with($routeName, 'settings.backup.')) {
            return false;
        }

        $filename = (string) $request->route('filename', '');

        match ($routeName) {
            'settings.backup.create', 'settings.backup.create.init' => AuditLogRecorder::recordBackup('create', [
                'type' => $request->input('type'),
                'comment' => $request->input('comment'),
            ]),
            'settings.backup.download' => AuditLogRecorder::recordBackup('download', ['filename' => $filename]),
            'settings.backup.delete' => AuditLogRecorder::recordBackup('delete', ['filename' => $filename]),
            'settings.backup.contents', 'settings.backup.file' => AuditLogRecorder::recordBackup('view', ['filename' => $filename]),
            default => null,
        };

        return in_array($routeName, [
            'settings.backup.create',
            'settings.backup.create.init',
            'settings.backup.download',
            'settings.backup.delete',
            'settings.backup.contents',
            'settings.backup.file',
        ], true);
    }
}
