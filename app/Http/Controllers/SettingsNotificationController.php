<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use App\Models\HospitalLineRecipient;
use App\Models\LineMessageLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AppSettingService;
use App\Services\ChannelSettingsService;
use App\Services\EmailNotificationChannel;
use App\Services\LineCollectionNotificationService;
use App\Services\InAppNotificationRetentionService;
use App\Services\NotificationRuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class SettingsNotificationController extends Controller
{
    public function __construct(
        private readonly ChannelSettingsService $channelSettings,
        private readonly NotificationRuleService $notificationRules,
    ) {}

    public function index(Request $request)
    {
        $tab = in_array($request->query('tab'), ['overview', 'line', 'email', 'rules', 'logs'], true)
            ? $request->query('tab')
            : 'overview';

        $lineSummary = ['configured' => false, 'enabled' => false, 'source' => 'env', 'keys_in_db' => 0];
        $emailSummary = ['configured' => false, 'enabled' => false, 'source' => 'env', 'keys_in_db' => 0];
        $lineSettings = [];
        $portalLineSettings = [];
        $emailSettings = [];
        $rulesMatrix = [];
        $rulesCount = 0;
        $events = [];
        $eventGroups = [];
        $hospitalsForLineTest = collect();
        $rolesForRules = collect();
        $usersForRules = collect();
        $permissionOptions = [];
        $recipientModes = [];
        $deliveryLogs = null;
        $lineMessageLogs = null;
        $logHospitals = collect();
        $deliveryLogRetentionDays = 90;
        $dispatcherEnabled = true;
        $inAppRetentionDays = (int) config('notification.in_app.retention_days_default', 30);
        $inAppRetentionOptions = [(int) config('notification.in_app.retention_days_default', 30)];
        $inAppRetentionCutoff = now()->subDays($inAppRetentionDays);

        $logSource = $tab === 'logs' ? $request->query('log_source', 'email') : 'email';
        if (! in_array($logSource, ['email', 'line'], true)) {
            $logSource = 'email';
        }

        if (in_array($tab, ['overview', 'line'], true)) {
            $lineSummary = $this->channelSettings->getChannelSummary('line');
        }
        if (in_array($tab, ['overview', 'email'], true)) {
            $emailSummary = $this->channelSettings->getChannelSummary('email');
        }

        if ($tab === 'line') {
            $lineSettings = $this->channelSettings->allForChannel('line');
            $portalLineSettings = $this->channelSettings->allForChannel('portal');
            $hospitalsForLineTest = Hospital::query()
                ->where('inactive', 0)
                ->whereHas('activeLineRecipients')
                ->with(['activeLineRecipients' => function ($q) {
                    $q->orderByRaw("CASE WHEN role = 'primary' THEN 0 WHEN role = 'backup' THEN 1 ELSE 2 END");
                }])
                ->orderBy('hospital_name')
                ->get(['id', 'hospital_name']);
        }

        if ($tab === 'email') {
            $emailSettings = $this->channelSettings->allForChannel('email');
        }

        if (in_array($tab, ['overview', 'rules'], true)) {
            $allRules = $this->notificationRules->all();
            $rulesCount = $allRules->count();
            if ($rulesCount === 0) {
                $this->notificationRules->seedDefaults(onlyMissing: true);
                $allRules = $this->notificationRules->all();
                $rulesCount = $allRules->count();
            }
        }

        if ($tab === 'rules') {
            $events = config('notification.events', []);
            $eventGroups = config('notification.event_groups', []);
            $rulesMatrix = $this->notificationRules->matrix();
            $rolesForRules = Role::query()->where('inactive', 0)->orderBy('name')->get(['id', 'name']);
            $usersForRules = User::query()->where('inactive', 0)->orderBy('uname')->get(['id', 'uname', 'full_name', 'email']);
            $permissionOptions = config('web_permissions.definitions', []);
            $recipientModes = config('notification.recipient_modes', []);
        }

        if ($tab === 'overview') {
            $dispatcherEnabled = ! in_array(
                (string) app(AppSettingService::class)->get('notifications_dispatcher_enabled', '1'),
                ['0', 'false', 'off'],
                true
            );
            $inAppRetention = app(InAppNotificationRetentionService::class);
            $inAppRetentionDays = $inAppRetention->currentDays();
            $inAppRetentionOptions = $inAppRetention->allowedDays();
            $inAppRetentionCutoff = $inAppRetention->cutoffDate();
        }

        if ($tab === 'logs') {
            $deliveryLogRetentionDays = (int) app(AppSettingService::class)->getInt('notification_delivery_log_retention_days', 90);
            if ($logSource === 'line') {
                $lineQuery = LineMessageLog::query()
                    ->with(['hospital:id,hospital_name', 'transaction:id,ref_no'])
                    ->orderByDesc('sent_at');
                if ($request->filled('line_hospital_id')) {
                    $lineQuery->where('hospital_id', (int) $request->input('line_hospital_id'));
                }
                if ($request->filled('log_status')) {
                    $lineQuery->where('status', $request->string('log_status'));
                }
                $lineMessageLogs = $lineQuery->paginate(30)->withQueryString();
                $logHospitals = Hospital::query()->where('inactive', 0)->orderBy('hospital_name')->get(['id', 'hospital_name']);
            } else {
                $logQuery = DB::table('tb_notification_delivery_log')->orderByDesc('created_at');
                if ($request->filled('log_status')) {
                    $logQuery->where('status', $request->string('log_status'));
                }
                $deliveryLogs = $logQuery->paginate(30)->withQueryString();
            }
        }

        return view('settings.notifications', [
            'tab' => $tab,
            'lineSummary' => $lineSummary,
            'emailSummary' => $emailSummary,
            'lineSettings' => $lineSettings,
            'portalLineSettings' => $portalLineSettings,
            'emailSettings' => $emailSettings,
            'lineWebhookUrl' => URL::to('/api/line/webhook'),
            'events' => $events,
            'eventGroups' => $eventGroups,
            'rulesMatrix' => $rulesMatrix,
            'rulesCount' => $rulesCount,
            'hospitalsForLineTest' => $hospitalsForLineTest,
            'appDebug' => (bool) config('app.debug'),
            'rolesForRules' => $rolesForRules,
            'usersForRules' => $usersForRules,
            'permissionOptions' => $permissionOptions,
            'recipientModes' => $recipientModes,
            'deliveryLogs' => $deliveryLogs,
            'lineMessageLogs' => $lineMessageLogs,
            'logSource' => $logSource,
            'logHospitals' => $logHospitals,
            'deliveryLogRetentionDays' => $deliveryLogRetentionDays,
            'dispatcherEnabled' => $dispatcherEnabled,
            'inAppRetentionDays' => $inAppRetentionDays,
            'inAppRetentionOptions' => $inAppRetentionOptions,
            'inAppRetentionCutoff' => $inAppRetentionCutoff,
        ]);
    }

    public function updateInAppRetention(Request $request, InAppNotificationRetentionService $retention)
    {
        $validated = $request->validate([
            'retention_days' => ['required', 'integer', Rule::in($retention->allowedDays())],
        ], [
            'retention_days.required' => 'กรุณาเลือกจำนวนวัน',
            'retention_days.in' => 'จำนวนวันไม่ถูกต้อง',
        ]);

        $oldDays = $retention->currentDays();
        $newDays = (int) $validated['retention_days'];
        $retention->setDays($newDays);
        $deleted = $retention->pruneExpired($newDays);

        $message = 'บันทึกระยะเก็บการแจ้งเตือนในกระดิ่ง '.$newDays.' วันแล้ว';
        if ($deleted > 0) {
            $message .= ' (ลบรายการเก่า '.number_format($deleted).' รายการ)';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'retention_days' => $newDays,
                'old_retention_days' => $oldDays,
                'pruned' => $deleted,
            ]);
        }

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'overview'])
            ->with('success', $message);
    }

    public function applyRulesPreset(Request $request)
    {
        $preset = $request->input('preset');
        if (! in_array($preset, ['production', 'quiet'], true)) {
            return back()->withErrors(['preset' => 'Preset ไม่ถูกต้อง']);
        }

        $this->notificationRules->applyPreset($preset);

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'rules'])
            ->with('success', 'ใช้ชุดกฎ «'.($preset === 'production' ? 'Production' : 'เงียบ').'» แล้ว');
    }

    public function updateDeliveryLogRetention(Request $request, AppSettingService $appSettings)
    {
        $validated = $request->validate([
            'days' => ['required', 'integer', 'min:7', 'max:365'],
        ]);

        $appSettings->set('notification_delivery_log_retention_days', (string) $validated['days']);

        $message = 'บันทึกระยะเก็บประวัติอีเมล '.$validated['days'].' วันแล้ว';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'days' => (int) $validated['days'],
            ]);
        }

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'logs', 'log_source' => 'email'])
            ->with('success', $message);
    }

    public function updateRules(Request $request)
    {
        $input = $request->input('rules', []);
        if (! is_array($input)) {
            return back()->withErrors(['rules' => 'ข้อมูลกฎไม่ถูกต้อง']);
        }

        foreach ($input as $eventKey => $channels) {
            if (! is_array($channels)) {
                continue;
            }
            foreach ($channels as $channel => $row) {
                if (is_array($row)) {
                    $input[$eventKey][$channel]['enabled'] = isset($row['enabled']);
                }
            }
        }

        $this->notificationRules->syncFromRequest($input);

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'rules'])
            ->with('success', 'บันทึกกฎการแจ้งเตือนเรียบร้อยแล้ว');
    }

    public function updateDispatcherToggle(Request $request, AppSettingService $appSettings)
    {
        $appSettings->set('notifications_dispatcher_enabled', $request->boolean('enabled') ? '1' : '0');

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'overview'])
            ->with('success', 'อัปเดตการใช้งานตัวกลางแจ้งเตือนแล้ว');
    }

    public function updateLine(Request $request)
    {
        $rules = [
            'enabled' => ['nullable', 'boolean'],
            'channel_secret' => ['nullable', 'string', 'max:500'],
            'channel_access_token' => ['nullable', 'string', 'max:2000'],
            'near_distance_km' => ['required', 'numeric', 'min:0.1', 'max:100'],
            'webhook_enabled' => ['nullable', 'boolean'],
            'web_test_driver_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'web_test_driver_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'login_channel_id' => ['nullable', 'string', 'max:64'],
            'login_channel_secret' => ['nullable', 'string', 'max:500'],
            'liff_id' => ['nullable', 'string', 'max:64'],
        ];

        if (config('app.debug')) {
            $rules['webhook_skip_signature_verify'] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules, [], [
            'near_distance_km' => 'ระยะใกล้ถึง (กม.)',
            'channel_secret' => 'Channel secret',
            'channel_access_token' => 'Channel access token',
        ]);

        $userId = auth()->id();
        $payload = [
            'enabled' => $request->boolean('enabled'),
            'near_distance_km' => (float) $validated['near_distance_km'],
            'webhook_enabled' => $request->boolean('webhook_enabled'),
        ];

        if ($request->filled('channel_secret')) {
            $payload['channel_secret'] = $validated['channel_secret'];
        }
        if ($request->filled('channel_access_token')) {
            $payload['channel_access_token'] = $validated['channel_access_token'];
        }

        if (array_key_exists('web_test_driver_lat', $validated) && $validated['web_test_driver_lat'] !== null) {
            $payload['web_test_driver_lat'] = (string) $validated['web_test_driver_lat'];
        }
        if (array_key_exists('web_test_driver_lng', $validated) && $validated['web_test_driver_lng'] !== null) {
            $payload['web_test_driver_lng'] = (string) $validated['web_test_driver_lng'];
        }

        if (config('app.debug')) {
            $payload['webhook_skip_signature_verify'] = $request->boolean('webhook_skip_signature_verify');
        }

        $this->channelSettings->setMany('line', $payload, $userId);

        $portalPayload = [];
        if ($request->filled('login_channel_id')) {
            $portalPayload['login_channel_id'] = $validated['login_channel_id'];
        }
        if ($request->filled('login_channel_secret')) {
            $portalPayload['login_channel_secret'] = $validated['login_channel_secret'];
        }
        if ($request->has('liff_id')) {
            $portalPayload['liff_id'] = $validated['liff_id'] ?? '';
        }
        if ($portalPayload !== []) {
            $this->channelSettings->setMany('portal', $portalPayload, $userId);
        }

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'line'])
            ->with('success', 'บันทึกการตั้งค่า LINE เรียบร้อยแล้ว');
    }

    public function testLinePush(Request $request, LineCollectionNotificationService $line): JsonResponse
    {
        $validated = $request->validate([
            'hospital_id' => ['required', 'integer', Rule::exists('tb_hospital', 'id')->where('inactive', 0)],
            'line_user_id' => ['nullable', 'string', 'max:64', 'regex:/^U[a-zA-Z0-9]+$/'],
        ], [
            'line_user_id.regex' => 'LINE userId ต้องขึ้นต้นด้วย U',
        ]);

        $hospital = Hospital::findOrFail($validated['hospital_id']);
        $lineUserId = $validated['line_user_id'] ?? null;

        if ($lineUserId === null || $lineUserId === '') {
            $recipient = HospitalLineRecipient::query()
                ->where('hospital_id', $hospital->id)
                ->where('is_active', true)
                ->orderByRaw("CASE WHEN role = 'primary' THEN 0 WHEN role = 'backup' THEN 1 ELSE 2 END")
                ->first();

            if ($recipient === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'โรงพยาบาลนี้ยังไม่มีผู้รับ LINE ที่เปิดใช้งาน — ไปเพิ่มที่หน้าโรงพยาบาล',
                ], 422);
            }

            $lineUserId = $recipient->line_user_id;
        }

        if (! $this->channelSettings->isLineConfigured()) {
            return response()->json([
                'success' => false,
                'message' => 'ยังไม่ได้ตั้ง Channel access token',
            ], 422);
        }

        $result = $line->sendTestToHospital($hospital, $lineUserId);

        return response()->json([
            'success' => (bool) ($result['ok'] ?? false),
            'message' => $result['message'] ?? 'ไม่ทราบผลลัพธ์',
            'line_user_id' => $lineUserId,
        ], ($result['ok'] ?? false) ? 200 : 422);
    }

    public function updateEmail(Request $request)
    {
        $validated = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'mailer' => ['required', 'in:smtp,log'],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'in:none,tls,ssl'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:500'],
            'from_address' => ['nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
        ], [], [
            'host' => 'SMTP host',
            'from_address' => 'อีเมลผู้ส่ง',
        ]);

        if ($validated['mailer'] === 'smtp' && empty($validated['host'])) {
            return back()->withErrors(['host' => 'กรุณาระบุ SMTP host เมื่อใช้ mailer smtp'])->withInput();
        }

        $payload = [
            'enabled' => $request->boolean('enabled'),
            'mailer' => $validated['mailer'],
            'host' => $validated['host'] ?? null,
            'port' => isset($validated['port']) ? (int) $validated['port'] : 587,
            'encryption' => $validated['encryption'] ?? 'tls',
            'username' => $validated['username'] ?? null,
            'from_address' => $validated['from_address'] ?? null,
            'from_name' => $validated['from_name'] ?? null,
        ];

        if ($request->filled('password')) {
            $payload['password'] = $validated['password'];
        }

        $this->channelSettings->setMany('email', $payload, auth()->id());

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'email'])
            ->with('success', 'บันทึกการตั้งค่าอีเมลเรียบร้อยแล้ว');
    }

    public function testEmail(Request $request, EmailNotificationChannel $emailChannel): JsonResponse
    {
        $validated = $request->validate([
            'to' => ['required', 'email', 'max:255'],
        ]);

        $result = $emailChannel->sendTest($validated['to']);

        return response()->json([
            'success' => $result['ok'],
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 422);
    }

    public function testEmailConnection(Request $request, EmailNotificationChannel $emailChannel): JsonResponse
    {
        $validated = $request->validate([
            'mailer' => ['required', 'in:smtp,log'],
            'host' => ['nullable', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'in:none,tls,ssl'],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:500'],
        ]);

        $password = $validated['password'] ?? '';
        if ($password === '') {
            $password = (string) ($this->channelSettings->getString('email', 'password') ?? '');
        }

        $result = $emailChannel->testSmtpConnection([
            'mailer' => $validated['mailer'],
            'host' => $validated['host'] ?? null,
            'port' => isset($validated['port']) ? (int) $validated['port'] : 587,
            'encryption' => $validated['encryption'] ?? 'tls',
            'username' => $validated['username'] ?? null,
            'password' => $password !== '' ? $password : null,
        ]);

        return response()->json([
            'success' => $result['ok'],
            'message' => $result['message'],
        ], $result['ok'] ? 200 : 422);
    }

    public function importFromEnv(Request $request)
    {
        $overwrite = $request->boolean('overwrite');
        $lineCount = $this->channelSettings->importFromEnv('line', $overwrite);
        $emailCount = $this->channelSettings->importFromEnv('email', $overwrite);
        $rulesInserted = $this->notificationRules->seedDefaults(onlyMissing: ! $overwrite);

        return redirect()
            ->route('settings.notifications.index', ['tab' => 'overview'])
            ->with('success', "นำเข้าจาก .env แล้ว — LINE {$lineCount} คีย์, อีเมล {$emailCount} คีย์, กฎใหม่ {$rulesInserted} รายการ");
    }
}
