<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Services\AppSettingService;
use App\Services\ApplicationLogAlertReader;
use App\Services\ApplicationLogRetentionService;
use App\Services\AuditLogRetentionService;
use App\Services\LogAutoFeedbackTicketService;
use App\Services\BackupService;
use App\Services\NotificationDispatcherService;
use App\Services\TransactionArchiveService;
use Illuminate\Validation\Rule;
use App\Models\AuditLog;
use Illuminate\Support\Str;
use Laravel\Telescope\Contracts\ClearableRepository;
use Laravel\Telescope\Contracts\PrunableRepository;

class SettingsController extends Controller
{
    /**
     * Display the settings page.
     */
    public function index()
    {
        return view('settings.index');
    }

    /**
     * Display maintenance tools page.
     */
    public function maintenance()
    {
        $telescopePruneHours = (int) env('TELESCOPE_PRUNE_HOURS', 48);

        $archiveCandidates = [
            '3_months' => 0,
            '6_months' => 0,
            '1_year' => 0,
            '2_years' => 0,
        ];
        try {
            $archiveSvc = app(TransactionArchiveService::class);
            $archiveCandidates = $archiveSvc->countCandidatesForCutoffs([
                '3_months' => now()->subMonths(3),
                '6_months' => now()->subMonths(6),
                '1_year' => now()->subYear(),
                '2_years' => now()->subYears(2),
            ]);
        } catch (\Throwable $e) {
            // หน้านี้ต้องแสดงปุ่มได้เสมอ แม้นับจำนวนล่วงหน้าจะล้มเหลว
        }

        return view('settings.maintenance', [
            'telescopePruneHours' => $telescopePruneHours,
            'archiveCandidates' => $archiveCandidates,
        ]);
    }

    /**
     * Archive completed transactions older than the preset cutoff (doc_date &lt; cutoff, time_out set).
     */
    public function archiveTransactions(Request $request)
    {
        $request->validate([
            'preset' => 'required|string|in:3_months,6_months,1_year,2_years',
            'batch_size' => 'nullable|integer|min:50|max:2000',
        ]);

        $batch = max(50, min(2000, (int) ($request->input('batch_size') ?: 120)));

        $cutoff = $this->archiveCutoffFromPreset($request->preset);

        try {
            $service = app(TransactionArchiveService::class);
            $result = $service->archiveBefore($cutoff, $batch);

            AuditLog::createLog('archive', null, null, [
                'preset' => $request->preset,
                'cutoff' => $cutoff->toDateString(),
                'moved_transactions' => $result['moved_transactions'],
                'batches' => $result['batches'],
            ], 'Archived '.$result['moved_transactions'].' transaction(s); cutoff '.$cutoff->toDateString());

            Cache::forget('transaction_stats');
            cache()->forget('dashboard_stats_'.now()->format('Y-m-d'));

            return response()->json([
                'success' => true,
                'message' => 'ย้ายไป Archive แล้ว '.$result['moved_transactions'].' รายการ (วันที่เอกสารก่อน '.$cutoff->format('d/m/Y').'; เฉพาะรายการเสร็จสิ้นแล้ว)',
                'moved_transactions' => $result['moved_transactions'],
                'batches' => $result['batches'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Start a chunked archive run (progress via archiveTransactionsStep).
     */
    public function archiveTransactionsStart(Request $request)
    {
        $request->validate([
            'preset' => 'required|string|in:3_months,6_months,1_year,2_years',
            'batch_size' => 'nullable|integer|min:50|max:2000',
        ]);

        $batchSize = max(50, min(2000, (int) ($request->input('batch_size') ?: 120)));
        $cutoff = $this->archiveCutoffFromPreset($request->preset);

        try {
            $service = app(TransactionArchiveService::class);
            $total = $service->countCandidates($cutoff);

            if ($total === 0) {
                return response()->json([
                    'success' => true,
                    'total' => 0,
                    'run_id' => null,
                    'message' => 'ไม่มีรายการที่เข้าเกณฑ์',
                ]);
            }

            $runId = (string) Str::uuid();
            $cacheKey = 'archive_progress:'.$runId;

            Cache::put($cacheKey, [
                'total' => $total,
                'processed' => 0,
                'cutoff' => $cutoff->toDateString(),
                'preset' => $request->preset,
                't0' => microtime(true),
                'batch_size' => $batchSize,
            ], now()->addHours(2));

            return response()->json([
                'success' => true,
                'run_id' => $runId,
                'total' => $total,
                'cutoff' => $cutoff->format('d/m/Y'),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process one archive batch and return progress (%, ETA).
     */
    public function archiveTransactionsStep(Request $request)
    {
        $request->validate([
            'run_id' => 'required|uuid',
        ]);

        $key = 'archive_progress:'.$request->run_id;
        $state = Cache::get($key);

        if (! $state || ! is_array($state)) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบงาน archive หรือหมดอายุ — ลองเริ่มใหม่',
            ], 422);
        }

        $cutoff = Carbon::parse($state['cutoff'])->startOfDay();
        $batchSize = (int) ($state['batch_size'] ?? 120);

        try {
            $service = app(TransactionArchiveService::class);
            $result = $service->archiveNextBatch($cutoff, $batchSize);

            $state['processed'] = ((int) ($state['processed'] ?? 0)) + $result['moved'];

            $elapsed = microtime(true) - (float) ($state['t0'] ?? microtime(true));
            $rate = ($elapsed > 0.001 && (int) $state['processed'] > 0)
                ? ((int) $state['processed'] / $elapsed)
                : null;
            $remaining = max(0, (int) $state['total'] - (int) $state['processed']);
            $etaSeconds = ($rate !== null && $rate > 0)
                ? round($remaining / $rate, 1)
                : null;

            $percent = min(100.0, round(((int) $state['processed'] / max(1, (int) $state['total'])) * 100, 1));

            if ($result['done']) {
                AuditLog::createLog('archive', null, null, [
                    'preset' => $state['preset'] ?? null,
                    'cutoff' => $cutoff->toDateString(),
                    'moved_transactions' => (int) $state['processed'],
                ], 'Archived '.(int) $state['processed'].' transaction(s); cutoff '.$cutoff->toDateString());

                Cache::forget($key);
                Cache::forget('transaction_stats');
                cache()->forget('dashboard_stats_'.now()->format('Y-m-d'));

                return response()->json([
                    'success' => true,
                    'done' => true,
                    'processed' => (int) $state['processed'],
                    'total' => (int) $state['total'],
                    'percent' => 100,
                    'eta_seconds' => 0,
                    'moved_this_step' => $result['moved'],
                    'message' => 'ย้ายไป Archive แล้ว '.(int) $state['processed'].' รายการ (วันที่เอกสารก่อน '.$cutoff->format('d/m/Y').'; เฉพาะรายการเสร็จสิ้นแล้ว)',
                ]);
            }

            Cache::put($key, $state, now()->addHours(2));

            return response()->json([
                'success' => true,
                'done' => false,
                'processed' => (int) $state['processed'],
                'total' => (int) $state['total'],
                'percent' => $percent,
                'eta_seconds' => $etaSeconds,
                'moved_this_step' => $result['moved'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    private function archiveCutoffFromPreset(string $preset): Carbon
    {
        return match ($preset) {
            '3_months' => Carbon::now()->subMonths(3)->startOfDay(),
            '6_months' => Carbon::now()->subMonths(6)->startOfDay(),
            '1_year' => Carbon::now()->subYear()->startOfDay(),
            '2_years' => Carbon::now()->subYears(2)->startOfDay(),
            default => Carbon::now()->subMonths(3)->startOfDay(),
        };
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'transaction_alerts' => 'boolean',
            'system_updates' => 'boolean',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าการแจ้งเตือน (ในที่นี้จะเก็บใน session หรือตาราง settings ในอนาคต)
        session([
            'settings.notifications' => [
                'email_notifications' => $request->boolean('email_notifications'),
                'sms_notifications' => $request->boolean('sms_notifications'),
                'push_notifications' => $request->boolean('push_notifications'),
                'transaction_alerts' => $request->boolean('transaction_alerts'),
                'system_updates' => $request->boolean('system_updates'),
            ]
        ]);

        return redirect()->route('settings.notifications.index')
            ->with('success', 'อัปเดตการตั้งค่า (ชั่วคราวใน session) — ใช้หน้าตั้งค่าการแจ้งเตือนเพื่อบันทึถาวร');
    }

    /**
     * Update display settings.
     */
    public function updateDisplay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'theme' => 'required|in:light,dark,auto',
            'language' => 'required|in:th,en',
            'timezone' => 'required|string',
            'date_format' => 'required|in:d/m/Y,m/d/Y,Y-m-d',
            'time_format' => 'required|in:12,24',
        ], [
            'theme.required' => 'กรุณาเลือกธีม',
            'theme.in' => 'ธีมที่เลือกไม่ถูกต้อง',
            'language.required' => 'กรุณาเลือกภาษา',
            'language.in' => 'ภาษาที่เลือกไม่ถูกต้อง',
            'timezone.required' => 'กรุณาเลือกเขตเวลา',
            'date_format.required' => 'กรุณาเลือกรูปแบบวันที่',
            'date_format.in' => 'รูปแบบวันที่ไม่ถูกต้อง',
            'time_format.required' => 'กรุณาเลือกรูปแบบเวลา',
            'time_format.in' => 'รูปแบบเวลาไม่ถูกต้อง',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าการแสดงผล
        session([
            'settings.display' => [
                'theme' => $request->theme,
                'language' => $request->language,
                'timezone' => $request->timezone,
                'date_format' => $request->date_format,
                'time_format' => $request->time_format,
            ]
        ]);

        return redirect()->route('settings.index')->with('success', 'อัปเดตการตั้งค่าการแสดงผลเรียบร้อยแล้ว');
    }

    /**
     * Update security settings.
     */
    public function updateSecurity(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'two_factor_auth' => 'boolean',
            'login_notifications' => 'boolean',
            'session_timeout' => 'required|integer|min:15|max:480',
        ], [
            'session_timeout.required' => 'กรุณาระบุเวลาหมดอายุของเซสชัน',
            'session_timeout.integer' => 'เวลาหมดอายุต้องเป็นตัวเลข',
            'session_timeout.min' => 'เวลาหมดอายุต้องไม่น้อยกว่า 15 นาที',
            'session_timeout.max' => 'เวลาหมดอายุต้องไม่เกิน 480 นาที (8 ชั่วโมง)',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // บันทึกการตั้งค่าความปลอดภัย
        session([
            'settings.security' => [
                'two_factor_auth' => $request->boolean('two_factor_auth'),
                'login_notifications' => $request->boolean('login_notifications'),
                'session_timeout' => $request->session_timeout,
            ]
        ]);

        return redirect()->route('settings.index')->with('success', 'อัปเดตการตั้งค่าความปลอดภัยเรียบร้อยแล้ว');
    }

    /**
     * Export user data.
     */
    public function exportData()
    {
        $user = Auth::user();
        // User data is already loaded
        
        $data = [
            'user_info' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'department' => $user->department,
                'created_at' => $user->created_at,
                'last_login' => now(),
            ],
            'user_level' => $user->user_level,
            'settings' => session('settings', []),
            'exported_at' => now(),
        ];

        $filename = 'user_data_' . $user->id . '_' . now()->format('Y-m-d_H-i-s') . '.json';
        
        return response()->json($data, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Clear user data.
     */
    public function clearData(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'confirm_clear' => 'required|accepted',
        ], [
            'confirm_clear.required' => 'กรุณายืนยันการลบข้อมูล',
            'confirm_clear.accepted' => 'กรุณายืนยันการลบข้อมูล',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // ล้างข้อมูลการตั้งค่าใน session
        session()->forget('settings');
        
        return redirect()->route('settings.index')->with('success', 'ล้างข้อมูลการตั้งค่าเรียบร้อยแล้ว');
    }





    /**
     * Display backup management page.
     */
    public function backup(BackupService $backupService)
    {
        $backups = $backupService->listBackups();

        return view('settings.backup', compact('backups'));
    }

    /**
     * Start a stepped backup job (returns job_id for progress polling).
     */
    public function createBackupInit(Request $request, BackupService $backupService)
    {
        $type = $request->input('type', BackupService::TYPE_DATABASE);
        $comment = (string) $request->input('comment', '');

        $result = $backupService->startCreateJob($type, $comment, (int) Auth::id());

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Run the next step of a backup job.
     */
    public function createBackupStep(Request $request, BackupService $backupService)
    {
        $jobId = (string) $request->input('job_id', '');

        $result = $backupService->runCreateJobStep($jobId, (int) Auth::id());

        if (! empty($result['done'])) {
            $this->notifyBackupResult((bool) ($result['success'] ?? false), (string) ($result['message'] ?? ''), $result['filename'] ?? null);
        }

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Create a new backup in one request (legacy).
     */
    public function createBackup(Request $request, BackupService $backupService)
    {
        $type = $request->input('type', BackupService::TYPE_DATABASE);
        $comment = (string) $request->input('comment', '');

        $result = $backupService->create($type, $comment);

        $this->notifyBackupResult((bool) ($result['success'] ?? false), (string) ($result['message'] ?? ''), $result['filename'] ?? null);

        if ($request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        return redirect()
            ->route('settings.backup')
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * List contents of a backup archive (JSON tree).
     */
    public function backupContents(string $filename, BackupService $backupService)
    {
        $result = $backupService->getContentsTree($filename);

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Preview a file inside a backup archive.
     */
    public function backupFilePreview(Request $request, string $filename, BackupService $backupService)
    {
        $result = $backupService->getFileContent($filename, (string) $request->query('path', ''));

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Download a backup file.
     */
    public function downloadBackup(string $filename, BackupService $backupService)
    {
        $absolute = $backupService->downloadPath($filename);

        if ($absolute === null) {
            return redirect()->route('settings.backup')->with('error', 'ไม่พบไฟล์สำรองข้อมูล');
        }

        return response()->download($absolute);
    }

    /**
     * Delete a backup file.
     */
    public function deleteBackup(Request $request, string $filename, BackupService $backupService)
    {
        if ($backupService->delete($filename)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'ลบไฟล์สำรองข้อมูลเรียบร้อยแล้ว']);
            }

            return redirect()->route('settings.backup')->with('success', 'ลบไฟล์สำรองข้อมูลเรียบร้อยแล้ว');
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => 'ไม่พบไฟล์สำรองข้อมูล'], 404);
        }

        return redirect()->route('settings.backup')->with('error', 'ไม่พบไฟล์สำรองข้อมูล');
    }

    /**
     * Display audit log page.
     */
    public function auditLog(
        Request $request,
        AuditLogRetentionService $retention,
        ApplicationLogRetentionService $appLogRetention,
        ApplicationLogAlertReader $logAlerts,
        LogAutoFeedbackTicketService $logAutoFeedback,
    ) {
        $retention->pruneIfDue();

        $tab = in_array($request->query('tab'), ['usage', 'app'], true)
            ? $request->query('tab')
            : ($request->filled('log_file') ? 'app' : 'usage');

        $recentLogAlerts = $logAlerts->recentAlerts(5);

        $auditRetentionDays = $retention->currentDays();
        $auditRetentionOptions = $retention->allowedDays();
        $auditRetentionCutoff = $retention->cutoffDate();

        $applicationLogFiles = [];
        $applicationLogContent = null;
        $applicationLogError = null;
        $applicationLogTruncated = false;
        $applicationLogSelected = '';

        if ($tab === 'app') {
            $auditLogs = new \Illuminate\Pagination\LengthAwarePaginator(
                [],
                0,
                20,
                max(1, (int) $request->input('page', 1)),
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $auditLogTotal = 0;
            $users = collect();

            $appLogRetention->pruneIfDue();
            $applicationLogFiles = $appLogRetention->listLogFiles();
        } else {
            $auditLogs = $this->buildAuditLogQuery($request)
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            $auditLogs->appends(array_merge(['tab' => 'usage'], $request->only(['user_id', 'action', 'date_from', 'date_to'])));
            $auditLogTotal = $this->auditLogSystemTotalCount($request, $auditLogs);
            $users = DB::table('tb_user')->select('id', 'uname', 'full_name')->get();
        }

        $logAutoFeedbackEnabled = $logAutoFeedback->isEnabled();
        $logAutoFeedbackDedupeHours = $logAutoFeedback->dedupeHours();
        $logAutoFeedbackMinLevel = $logAutoFeedback->minLevel();

        $appLogRetentionDays = $appLogRetention->currentDays();
        $appLogRetentionOptions = $appLogRetention->allowedDays();
        $appLogRetentionCutoff = $appLogRetention->cutoffDate();

        return view('settings.audit-log', compact(
            'tab',
            'auditLogs',
            'auditLogTotal',
            'users',
            'recentLogAlerts',
            'applicationLogFiles',
            'applicationLogContent',
            'applicationLogError',
            'applicationLogTruncated',
            'applicationLogSelected',
            'auditRetentionDays',
            'auditRetentionOptions',
            'auditRetentionCutoff',
            'appLogRetentionDays',
            'appLogRetentionOptions',
            'appLogRetentionCutoff',
            'logAutoFeedbackEnabled',
            'logAutoFeedbackDedupeHours',
            'logAutoFeedbackMinLevel',
        ));
    }

    public function updateLogAutoFeedback(Request $request, AppSettingService $appSettings): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'dedupe_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
        ]);

        if ($request->has('enabled')) {
            $appSettings->set('log_auto_feedback_enabled', $request->boolean('enabled') ? '1' : '0');
        }

        if (array_key_exists('dedupe_hours', $validated) && $validated['dedupe_hours'] !== null) {
            $appSettings->set('log_auto_feedback_dedupe_hours', (string) $validated['dedupe_hours']);
        }

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการตั้งค่าเปิดเคสจาก log แล้ว',
            'enabled' => in_array((string) $appSettings->get('log_auto_feedback_enabled', '0'), ['1', 'true'], true),
            'dedupe_hours' => (int) $appSettings->get('log_auto_feedback_dedupe_hours', '24'),
        ]);
    }

    /**
     * รายละเอียด log แอปหนึ่งรายการ (สำหรับ modal)
     */
    public function applicationLogEntry(Request $request, ApplicationLogAlertReader $logAlerts): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'log_file' => ['required', 'string', 'max:255'],
            'at' => ['required', 'string', 'max:32'],
            'level' => ['required', 'string', 'max:20'],
            'summary' => ['nullable', 'string', 'max:500'],
        ]);

        $entry = $logAlerts->findEntry(
            $validated['log_file'],
            $validated['at'],
            $validated['level'],
            $validated['summary'] ?? null,
        );

        if ($entry === null) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบรายการ log ในไฟล์ — อาจอยู่นอกส่วนที่อ่านได้ ลองเปิดไฟล์ log เต็มด้านล่าง',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'entry' => $entry,
        ]);
    }

    /**
     * ท้ายไฟล์ log แอป (สำหรับ modal)
     */
    public function applicationLogTail(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'log_file' => ['required', 'string', 'max:255'],
            'log_tail_kb' => ['nullable', 'integer', 'min:64', 'max:2048'],
        ]);

        $resolvedPath = $this->resolveStorageLogFilePath($validated['log_file']);
        if ($resolvedPath === null) {
            return response()->json([
                'success' => false,
                'message' => 'ไม่พบไฟล์หรือไม่อนุญาตให้อ่านไฟล์นี้',
            ], 404);
        }

        [$content, $truncated] = $this->readLogFileTail(
            $resolvedPath,
            (int) ($validated['log_tail_kb'] ?? 512)
        );

        return response()->json([
            'success' => true,
            'file' => basename($validated['log_file']),
            'content' => $content,
            'truncated' => $truncated,
        ]);
    }

    /**
     * ตั้งค่าจำนวนวันเก็บ Audit Log
     */
    public function updateAuditLogRetention(Request $request, AuditLogRetentionService $retention)
    {
        $validated = $request->validate([
            'retention_days' => ['required', 'integer', Rule::in($retention->allowedDays())],
        ], [
            'retention_days.required' => 'กรุณาเลือกจำนวนวัน',
            'retention_days.in' => 'จำนวนวันไม่ถูกต้อง',
        ]);

        try {
            $oldDays = $retention->currentDays();
            $newDays = (int) $validated['retention_days'];
            $retention->setDays($newDays);
            $deleted = $retention->pruneExpired($newDays);

            AuditLog::logActivity(
                'settings_update',
                'ตั้งค่าเก็บ Audit Log '.$newDays.' วัน (เดิม '.$oldDays.' วัน)',
                [
                    'setting' => 'audit_log_retention_days',
                    'retention_days' => $newDays,
                    'old_retention_days' => $oldDays,
                    'pruned' => $deleted,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'บันทึกการตั้งค่าเรียบร้อย (เก็บ '.$newDays.' วัน)'.
                    ($deleted > 0 ? ' — ลบรายการเก่า '.number_format($deleted).' รายการ' : ''),
                'retention_days' => $newDays,
                'deleted' => $deleted,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * ล้างประวัติใน tb_audit_logs (ตามตัวกรองหรือทั้งหมด)
     */
    public function clearAuditLogs(Request $request)
    {
        $validated = $request->validate([
            'scope' => 'required|in:filtered,all',
            'user_id' => 'nullable|integer',
            'action' => 'nullable|string|max:100',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ], [
            'scope.required' => 'กรุณาระบุขอบเขตการล้าง',
        ]);

        $scope = $validated['scope'];
        $filterMeta = [];

        try {
            if ($scope === 'all') {
                $deleted = (int) DB::table('tb_audit_logs')->count();
                DB::table('tb_audit_logs')->truncate();
            } else {
                $filterRequest = Request::create('/', 'POST', [
                    'user_id' => $validated['user_id'] ?? null,
                    'action' => $validated['action'] ?? null,
                    'date_from' => $validated['date_from'] ?? null,
                    'date_to' => $validated['date_to'] ?? null,
                ]);
                $deleted = $this->buildAuditLogQuery($filterRequest)->delete();
                $filterMeta = array_filter([
                    'user_id' => $validated['user_id'] ?? null,
                    'action' => $validated['action'] ?? null,
                    'date_from' => $validated['date_from'] ?? null,
                    'date_to' => $validated['date_to'] ?? null,
                ], fn ($v) => $v !== null && $v !== '');
            }

            AuditLog::logActivity(
                'audit_clear',
                'ล้างประวัติ Audit Log '.number_format($deleted).' รายการ',
                [
                    'scope' => $scope,
                    'deleted' => $deleted,
                    'filters' => $filterMeta !== [] ? $filterMeta : null,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'ล้างประวัติ Audit Log เรียบร้อยแล้ว ('.number_format($deleted).' รายการ)',
                'deleted' => $deleted,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * ล้างเนื้อหาไฟล์ log แอปพลิเคชันที่เลือก (storage/logs)
     */
    public function clearApplicationLogFile(Request $request, ApplicationLogRetentionService $appLogRetention)
    {
        $validated = $request->validate([
            'log_file' => 'required|string|max:255',
        ]);

        $filename = $validated['log_file'];

        try {
            $appLogRetention->clearFileContent($filename);

            AuditLog::logActivity(
                'clear_logs',
                'ล้างเนื้อหาไฟล์ log แอปพลิเคชัน: '.$filename,
                ['log_file' => $filename],
            );

            return response()->json([
                'success' => true,
                'message' => 'ล้างเนื้อหาไฟล์ '.$filename.' เรียบร้อยแล้ว (ไฟล์ยังอยู่)',
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    public function clearAllApplicationLogFiles(ApplicationLogRetentionService $appLogRetention)
    {
        try {
            $deleted = $appLogRetention->deleteAllLogFiles();

            AuditLog::logActivity(
                'clear_logs',
                'ลบไฟล์ log แอปพลิเคชันทั้งหมด '.count($deleted).' ไฟล์',
                ['deleted_files' => $deleted],
            );

            return response()->json([
                'success' => true,
                'message' => 'ลบไฟล์ log ทั้งหมดเรียบร้อยแล้ว ('.count($deleted).' ไฟล์)',
                'deleted' => $deleted,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateApplicationLogRetention(Request $request, ApplicationLogRetentionService $appLogRetention)
    {
        $validated = $request->validate([
            'retention_days' => ['required', 'integer', Rule::in($appLogRetention->allowedDays())],
        ], [
            'retention_days.required' => 'กรุณาเลือกจำนวนวัน',
            'retention_days.in' => 'จำนวนวันไม่ถูกต้อง',
        ]);

        try {
            $oldDays = $appLogRetention->currentDays();
            $newDays = (int) $validated['retention_days'];
            $appLogRetention->setDays($newDays);
            $deleted = $appLogRetention->pruneExpired($newDays);

            AuditLog::logActivity(
                'settings_update',
                'ตั้งค่าเก็บไฟล์ log แอป '.$newDays.' วัน (เดิม '.$oldDays.' วัน)',
                [
                    'setting' => 'app_log_retention_days',
                    'retention_days' => $newDays,
                    'old_retention_days' => $oldDays,
                    'pruned_files' => $deleted,
                ]
            );

            $message = 'บันทึกการตั้งค่าเรียบร้อย (เก็บไฟล์ log '.$newDays.' วัน)';
            if ($deleted !== []) {
                $message .= ' — ลบไฟล์เก่า '.count($deleted).' ไฟล์';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'retention_days' => $newDays,
                'deleted_files' => $deleted,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * @return \Illuminate\Database\Query\Builder
     */
    private function auditLogHasFilters(Request $request): bool
    {
        return $request->filled('user_id')
            || $request->filled('action')
            || $request->filled('date_from')
            || $request->filled('date_to');
    }

    /**
     * จำนวนรายการทั้งหมดในระบบ (ใช้เมื่อมีตัวกรอง — ไม่ซ้ำกับ count ของ paginate)
     */
    private function auditLogSystemTotalCount(Request $request, $paginator): int
    {
        if ($this->auditLogHasFilters($request)) {
            return (int) DB::table('tb_audit_logs')->count();
        }

        return (int) $paginator->total();
    }

    private function buildAuditLogQuery(Request $request)
    {
        $query = DB::table('tb_audit_logs');

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->user_id);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        return $query;
    }

    /**
     * List readable .log files in storage/logs (top-level only).
     *
     * @return array<int, array{name: string, size: int, modified: int}>
     */
    private function listStorageLogFiles(): array
    {
        $logsDir = storage_path('logs');
        $baseReal = realpath($logsDir);
        if ($baseReal === false || ! is_dir($baseReal)) {
            return [];
        }

        $files = [];
        foreach (File::files($baseReal) as $path) {
            $path = (string) $path;
            if (! is_file($path)) {
                continue;
            }
            $name = basename($path);
            if (! str_ends_with(strtolower($name), '.log')) {
                continue;
            }
            $mtime = @filemtime($path);
            $size = @filesize($path);
            $files[] = [
                'name' => $name,
                'size' => $size !== false ? $size : 0,
                'modified' => $mtime !== false ? $mtime : 0,
            ];
        }

        usort($files, fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);

        return $files;
    }

    /**
     * Resolve a log filename under storage/logs (no path traversal).
     */
    private function resolveStorageLogFilePath(string $name): ?string
    {
        $name = basename($name);
        if ($name === '' || $name === '.' || $name === '..') {
            return null;
        }
        if (! str_ends_with(strtolower($name), '.log')) {
            return null;
        }

        $baseReal = realpath(storage_path('logs'));
        if ($baseReal === false) {
            return null;
        }

        $candidate = $baseReal . DIRECTORY_SEPARATOR . $name;
        if (! is_file($candidate)) {
            return null;
        }

        $resolved = realpath($candidate);
        if ($resolved === false || ! is_file($resolved)) {
            return null;
        }

        $prefix = $baseReal . DIRECTORY_SEPARATOR;
        if (! Str::startsWith($resolved, $prefix)) {
            return null;
        }

        return $resolved;
    }

    /**
     * Read the tail of a log file (avoid loading huge files into memory).
     *
     * @return array{0: string, 1: bool} [content, truncated]
     */
    private function readLogFileTail(string $path, int $maxKb): array
    {
        $maxKb = max(64, min(2048, $maxKb));
        $maxBytes = $maxKb * 1024;

        $size = @filesize($path);
        if ($size === false) {
            return ['(ไม่สามารถอ่านขนาดไฟล์ได้)', false];
        }

        if ($size === 0) {
            return ['(ไฟล์ว่าง)', false];
        }

        if ($size <= $maxBytes) {
            $content = @file_get_contents($path);

            return [$content !== false ? $content : '(อ่านไฟล์ไม่สำเร็จ)', false];
        }

        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return ['(เปิดไฟล์ไม่สำเร็จ)', false];
        }

        fseek($handle, -$maxBytes, SEEK_END);
        $chunk = fread($handle, $maxBytes);
        fclose($handle);

        if ($chunk === false || $chunk === '') {
            return ['(อ่านไฟล์ไม่สำเร็จ)', true];
        }

        $firstNl = strpos($chunk, "\n");
        if ($firstNl !== false) {
            $chunk = substr($chunk, $firstNl + 1);
        }

        $header = sprintf(
            "… แสดงเฉพาะส่วนท้ายของไฟล์ (ขนาดรวม %s ไบต์; โหลดประมาณ %s ไบต์) …\n\n",
            number_format($size),
            number_format(strlen($chunk))
        );

        return [$header . $chunk, true];
    }

    /**
     * Clear system cache.
     */
    public function clearCache()
    {
        try {
            // Clear application cache
            Artisan::call('cache:clear');
            
            // Clear config cache
            Artisan::call('config:clear');
            
            // Clear route cache
            Artisan::call('route:clear');
            
            // Clear view cache
            Artisan::call('view:clear');
            
            // Clear compiled services
            Artisan::call('clear-compiled');
            
            // Optimize for production (optional)
            // Artisan::call('optimize');

            return response()->json([
                'success' => true,
                'message' => 'ล้าง cache เรียบร้อยแล้ว'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการล้าง cache: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Clear all caches / compiled files (alias for optimize:clear).
     */
    public function optimizeClear()
    {
        try {
            Artisan::call('optimize:clear');

            return response()->json([
                'success' => true,
                'message' => 'ล้าง cache/compiled files เรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Restart queue workers (useful after deploy/config change).
     */
    public function queueRestart()
    {
        try {
            Artisan::call('queue:restart');

            return response()->json([
                'success' => true,
                'message' => 'สั่ง restart queue workers เรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear application logs (laravel.log + performance log) safely.
     */
    public function clearLogs()
    {
        try {
            $paths = [
                storage_path('logs/laravel.log'),
                storage_path('logs/performance-' . now()->format('Y-m-d') . '.log'),
            ];

            foreach ($paths as $path) {
                if (File::exists($path)) {
                    File::put($path, '');
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'ล้างไฟล์ log เรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Prune Telescope entries older than N hours.
     */
    public function telescopePrune(Request $request)
    {
        $hours = (int) ($request->input('hours') ?? env('TELESCOPE_PRUNE_HOURS', 48));
        if ($hours <= 0) {
            $hours = 48;
        }

        try {
            // Telescope registers `telescope:prune` only when runningInConsole(), so
            // Artisan::call from HTTP would fail; mirror PruneCommand::handle instead.
            $pruned = app(PrunableRepository::class)->prune(
                now()->subHours($hours),
                (bool) $request->boolean('keep_exceptions')
            );

            return response()->json([
                'success' => true,
                'message' => "Prune Telescope เรียบร้อยแล้ว (ลบ {$pruned} รายการที่เก่ากว่า {$hours} ชั่วโมง)",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear all Telescope entries (dangerous: removes all Telescope history).
     */
    public function telescopeClear()
    {
        try {
            app(ClearableRepository::class)->clear();

            return response()->json([
                'success' => true,
                'message' => 'เคลียร์ข้อมูล Telescope ทั้งหมดเรียบร้อยแล้ว',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display system information page.
     */
    public function systemInfo()
    {
        $systemInfo = [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'server_os' => PHP_OS,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'database_driver' => config('database.default'),
            'database_version' => $this->getDatabaseVersion(),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug'),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
            'locale' => config('app.locale'),
            'disk_space' => $this->getDiskSpace(),
            'memory_usage' => $this->getMemoryUsage(),
            'uptime' => $this->getSystemUptime(),
        ];

        return view('settings.system-info', compact('systemInfo'));
    }

    /**
     * Get database version.
     */
    private function getDatabaseVersion()
    {
        try {
            $version = DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown';
            return $version;
        } catch (\Exception $e) {
            return 'Unknown';
        }
    }

    /**
     * Get disk space information.
     */
    private function getDiskSpace()
    {
        try {
            // Try to get disk space from current directory first (safer)
            $currentPath = base_path();
            
            // Check if we can access current directory
            if (is_readable($currentPath)) {
                $totalBytes = disk_total_space($currentPath);
                $freeBytes = disk_free_space($currentPath);
            } else {
                // Fallback: try to get from storage directory
                $storagePath = storage_path();
                if (is_readable($storagePath)) {
                    $totalBytes = disk_total_space($storagePath);
                    $freeBytes = disk_free_space($storagePath);
                } else {
                    // If all else fails, return unknown values
                    return [
                        'total' => 'ไม่สามารถเข้าถึงได้',
                        'used' => 'ไม่สามารถเข้าถึงได้',
                        'free' => 'ไม่สามารถเข้าถึงได้',
                        'percentage' => 0
                    ];
                }
            }
            
            if ($totalBytes === false || $freeBytes === false) {
                return [
                    'total' => 'ไม่สามารถเข้าถึงได้',
                    'used' => 'ไม่สามารถเข้าถึงได้',
                    'free' => 'ไม่สามารถเข้าถึงได้',
                    'percentage' => 0
                ];
            }
            
            $usedBytes = $totalBytes - $freeBytes;

            return [
                'total' => $this->formatBytes($totalBytes),
                'used' => $this->formatBytes($usedBytes),
                'free' => $this->formatBytes($freeBytes),
                'percentage' => round(($usedBytes / $totalBytes) * 100, 2)
            ];
        } catch (\Exception $e) {
            // Return safe fallback values
            return [
                'total' => 'ไม่สามารถเข้าถึงได้ (open_basedir restriction)',
                'used' => 'ไม่สามารถเข้าถึงได้',
                'free' => 'ไม่สามารถเข้าถึงได้',
                'percentage' => 0
            ];
        }
    }

    /**
     * Get memory usage information.
     */
    private function getMemoryUsage()
    {
        $memoryUsage = memory_get_usage(true);
        $peakMemoryUsage = memory_get_peak_usage(true);

        return [
            'current' => $this->formatBytes($memoryUsage),
            'peak' => $this->formatBytes($peakMemoryUsage)
        ];
    }

    /**
     * Get system uptime.
     */
    private function getSystemUptime()
    {
        try {
            // Check if shell_exec is available
            if (!function_exists('shell_exec') || !is_callable('shell_exec')) {
                return 'ไม่สามารถเข้าถึงได้ (shell_exec ถูก disable)';
            }
            
            if (PHP_OS_FAMILY === 'Windows') {
                $uptime = shell_exec('wmic os get lastbootuptime /value');
                return 'Windows - Uptime not available';
            } else {
                $uptime = shell_exec('uptime');
                return $uptime ? trim($uptime) : 'ไม่สามารถเข้าถึงได้';
            }
        } catch (\Exception $e) {
            return 'ไม่สามารถเข้าถึงได้ (shell_exec error)';
        }
    }

    /**
     * Format bytes to human readable format.
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    private function notifyBackupResult(bool $success, string $message, ?string $filename = null): void
    {
        try {
            $event = $success ? 'backup_completed' : 'backup_failed';
            $title = $success ? 'สำรองข้อมูลสำเร็จ' : 'สำรองข้อมูลล้มเหลว';
            app(NotificationDispatcherService::class)->dispatch(
                $event,
                $title,
                $message,
                array_filter(['filename' => $filename]),
            );
        } catch (\Throwable) {
            // ไม่ให้กระทบ flow สำรองข้อมูล
        }
    }
}
