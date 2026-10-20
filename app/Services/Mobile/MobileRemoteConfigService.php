<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Services\AppSettingService;
use App\Support\BacklogResolutionPolicy;
use App\Support\MobileHomeLayoutDefinition;
use App\Support\SchemaCache;
use App\Support\TransactionCollectionMode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MobileRemoteConfigService
{
    private const MAINTENANCE_MODE_CACHE_KEY = 'mobile_maintenance_mode_v1';

    private const PUBLIC_PAYLOAD_CACHE_KEY = 'mobile_public_config_payload_v1';

    private const PUBLIC_PAYLOAD_TTL_SECONDS = 30;

    private const AUTH_PAYLOAD_GEN_KEY = 'mobile_auth_config_gen';

    private const AUTH_PAYLOAD_TTL_SECONDS = 15;

    public function __construct(
        private readonly AppSettingService $settings,
        private readonly MobileHomeLayoutResolver $homeLayout,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function formValues(): array
    {
        $defaults = (array) config('mobile.defaults', []);
        $this->settings->warmUp($defaults);

        $out = [];
        foreach (array_keys($defaults) as $key) {
            $out[$key] = $this->settings->get($key, $defaults[$key]);
        }
        $out['mobile_config_version'] = $this->configVersion();

        return $out;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveFromForm(array $input): void
    {
        $this->settings->beginBatch();

        try {
            $this->saveDemoSection($input);
            $this->saveFieldSection($input);
            $this->saveMaintenanceSection($input);
            $this->saveMenusSection($input);
            $this->bumpConfigVersion();
        } finally {
            $this->settings->commitBatch();
        }
    }

    /**
     * Save only one settings tab (used by /settings/mobile?tab=…).
     *
     * @param  array<string, mixed>  $input
     */
    public function saveFromFormTab(array $input, string $tab): void
    {
        $this->settings->beginBatch();

        try {
            match ($tab) {
                'demo' => $this->saveDemoSection($input),
                'rules' => $this->saveRulesSection($input),
                'field' => $this->saveFieldSection($input),
                'maintenance' => $this->saveMaintenanceSection($input),
                'home', 'menus' => $this->saveMenusSection($input),
                default => throw new \InvalidArgumentException('Unknown mobile settings tab: '.$tab),
            };

            $this->bumpConfigVersion();
        } finally {
            $this->settings->commitBatch();
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveDemoSection(array $input): void
    {
        $defaults = (array) config('mobile.defaults', []);

        $demoEnabled = filter_var($input['mobile_demo_mode_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $this->settings->set('mobile_demo_mode_enabled', $this->boolToStored($demoEnabled));

        foreach ([
            'mobile_demo_bypass_gps',
            'mobile_demo_bypass_proximity',
            'mobile_demo_bypass_checkin_gate',
            'mobile_demo_bypass_backlog_gate',
            'mobile_demo_bypass_scheduled_due_gate',
            'mobile_demo_bypass_hardware_scan',
            'mobile_demo_bypass_manual_weight',
            'mobile_demo_bypass_departure_prereqs',
            'mobile_demo_bypass_tank_qr',
            'mobile_demo_force_sign_modes_none',
            'mobile_demo_bypass_end_day_equipment',
        ] as $key) {
            $this->settings->set(
                $key,
                $this->boolToStored($demoEnabled && filter_var($input[$key] ?? false, FILTER_VALIDATE_BOOLEAN)),
            );
        }

        // เลิกใช้ — Demo Mode ต้องกรองตามงาน/สายงานของพนักงานเสมอ
        $this->settings->set('mobile_demo_bypass_work_route_scope', '0');

        $showBanner = $demoEnabled && filter_var($input['mobile_show_environment_banner'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $this->settings->set('mobile_show_environment_banner', $this->boolToStored($showBanner));

        $banner = trim((string) ($input['mobile_environment_banner_text'] ?? ''));
        $maxBanner = (int) config('mobile.limits.mobile_environment_banner_text.max', 120);
        if (strlen($banner) > $maxBanner) {
            $banner = mb_substr($banner, 0, $maxBanner);
        }
        $this->settings->set('mobile_environment_banner_text', $banner !== '' ? $banner : (string) ($defaults['mobile_environment_banner_text'] ?? 'โหมดทดสอบ'));
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveFieldSection(array $input): void
    {
        $defaults = (array) config('mobile.defaults', []);

        $this->settings->set('mobile_require_gps', $this->boolToStored($input['mobile_require_gps'] ?? true));

        $radius = (float) ($input['mobile_hospital_checkin_radius_km'] ?? $defaults['mobile_hospital_checkin_radius_km'] ?? 1.0);
        $radiusMin = (float) config('mobile.limits.mobile_hospital_checkin_radius_km.min', 0.1);
        $radiusMax = (float) config('mobile.limits.mobile_hospital_checkin_radius_km.max', 50.0);
        $radius = max($radiusMin, min($radiusMax, $radius));

        $factoryRadius = (float) ($input['mobile_factory_checkin_radius_km'] ?? $defaults['mobile_factory_checkin_radius_km'] ?? 1.0);
        $factoryRadiusMin = (float) config('mobile.limits.mobile_factory_checkin_radius_km.min', 0.1);
        $factoryRadiusMax = (float) config('mobile.limits.mobile_factory_checkin_radius_km.max', 50.0);
        $factoryRadius = max($factoryRadiusMin, min($factoryRadiusMax, $factoryRadius));

        $stale = (int) ($input['mobile_checkin_stale_hours'] ?? $defaults['mobile_checkin_stale_hours'] ?? 15);
        $staleMin = (int) config('mobile.limits.mobile_checkin_stale_hours.min', 1);
        $staleMax = (int) config('mobile.limits.mobile_checkin_stale_hours.max', 168);
        $stale = max($staleMin, min($staleMax, $stale));

        $gateMode = (string) ($input['mobile_checkin_gate_mode'] ?? $defaults['mobile_checkin_gate_mode'] ?? MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS);
        if (! in_array($gateMode, [MobileCheckinGateService::MODE_FIRST_CHECKIN_TODAY, MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS], true)) {
            $gateMode = MobileCheckinGateService::MODE_LAST_ACTIVE_HOURS;
        }

        $this->settings->set('mobile_hospital_checkin_radius_km', (string) $radius);
        $this->settings->set('mobile_factory_checkin_radius_km', (string) $factoryRadius);
        $this->settings->set('mobile_checkin_gate_mode', $gateMode);
        $this->settings->set('mobile_checkin_stale_hours', (string) $stale);
        $this->settings->set(
            'mobile_factory_ops_require_employee_checkin',
            $this->boolToStored($input['mobile_factory_ops_require_employee_checkin'] ?? false),
        );
        $this->settings->set(
            'mobile_block_today_when_backlog_pending',
            $this->boolToStored($input['mobile_block_today_when_backlog_pending'] ?? true),
        );
        $this->settings->set(
            'mobile_block_today_when_scheduled_due_pending',
            $this->boolToStored($input['mobile_block_today_when_scheduled_due_pending'] ?? true),
        );
        $this->settings->set(
            'mobile_skip_hospital_tank_qr_check',
            $this->boolToStored($input['mobile_skip_hospital_tank_qr_check'] ?? false),
        );
        $this->settings->set(
            'mobile_require_prev_day_tank_on_truck',
            $this->boolToStored($input['mobile_require_prev_day_tank_on_truck'] ?? false),
        );
        $this->settings->set(
            'mobile_allow_cross_route_equipment',
            $this->boolToStored($input['mobile_allow_cross_route_equipment'] ?? false),
        );
        $this->settings->set(
            'mobile_allow_outside_factory_checkin',
            $this->boolToStored($input['mobile_allow_outside_factory_checkin'] ?? false),
        );
        $this->settings->set(
            'mobile_allow_outside_hospital_checkin',
            $this->boolToStored($input['mobile_allow_outside_hospital_checkin'] ?? false),
        );
        $this->settings->set(
            'mobile_show_all_start_work_factories',
            $this->boolToStored($input['mobile_show_all_start_work_factories'] ?? false),
        );
        $this->settings->set(
            'mobile_checkin_prepare_factory_selector_enabled',
            $this->boolToStored($input['mobile_checkin_prepare_factory_selector_enabled'] ?? true),
        );
        $this->settings->set(
            'mobile_require_employee_before_departure',
            $this->boolToStored($input['mobile_require_employee_before_departure'] ?? true),
        );
        $this->settings->set(
            'mobile_require_car_before_departure',
            $this->boolToStored($input['mobile_require_car_before_departure'] ?? true),
        );
        $this->settings->set(
            'mobile_require_equipment_before_departure',
            $this->boolToStored($input['mobile_require_equipment_before_departure'] ?? false),
        );
        $this->settings->set(
            'mobile_require_tank_on_truck_before_departure',
            $this->boolToStored($input['mobile_require_tank_on_truck_before_departure'] ?? false),
        );
        $this->settings->set(
            'mobile_show_line_customer_notices',
            $this->boolToStored($input['mobile_show_line_customer_notices'] ?? false),
        );

        app(MobileSignModeService::class)->saveFromInput($input);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveRulesSection(array $input): void
    {
        $this->saveFieldSection($input);
        $this->saveMaintenanceSection($input);
        $this->saveLoggingSection($input);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveLoggingSection(array $input): void
    {
        $this->settings->set(
            'mobile_client_logging_enabled',
            $this->boolToStored($input['mobile_client_logging_enabled'] ?? true),
        );
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveMaintenanceSection(array $input): void
    {
        $defaults = (array) config('mobile.defaults', []);

        $this->settings->set('mobile_maintenance_enabled', $this->boolToStored($input['mobile_maintenance_enabled'] ?? false));
        $maintenanceMsg = trim((string) ($input['mobile_maintenance_message'] ?? ''));
        $maxMaint = (int) config('mobile.limits.mobile_maintenance_message.max', 500);
        if (strlen($maintenanceMsg) > $maxMaint) {
            $maintenanceMsg = mb_substr($maintenanceMsg, 0, $maxMaint);
        }
        $this->settings->set(
            'mobile_maintenance_message',
            $maintenanceMsg !== '' ? $maintenanceMsg : (string) ($defaults['mobile_maintenance_message'] ?? '')
        );
        $this->settings->set(
            'mobile_login_emergency_enabled',
            $this->boolToStored($input['mobile_login_emergency_enabled'] ?? true),
        );
        $this->forgetPublicConfigCache();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function saveMenusSection(array $input): void
    {
        foreach ([
            'mobile_menu_collection_enabled',
            'mobile_menu_factory_enabled',
            'mobile_menu_checkin_prepare_enabled',
            'mobile_menu_tank_change_enabled',
            'mobile_menu_first_weight_enabled',
            'mobile_menu_factory_visit_enabled',
            'mobile_menu_transfer_hub_enabled',
            'mobile_menu_transfer_haul_enabled',
            'mobile_menu_end_of_day_enabled',
            'mobile_home_employee_profile_enabled',
        ] as $menuKey) {
            $this->settings->set($menuKey, $this->boolToStored($input[$menuKey] ?? true));
        }
    }

    /**
     * Public payload before login (maintenance only). Cached — this endpoint is
     * polled on app resume and must stay cheap so the 12s client timeout is not hit.
     *
     * @return array<string, mixed>
     */
    public function publicApiPayload(): array
    {
        return Cache::remember(
            self::PUBLIC_PAYLOAD_CACHE_KEY,
            now()->addSeconds(self::PUBLIC_PAYLOAD_TTL_SECONDS),
            fn () => $this->buildPublicApiPayload(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPublicApiPayload(): array
    {
        $defaults = (array) config('mobile.defaults', []);
        $versionKey = (string) config('mobile.config_version_key', 'mobile_config_version');
        $this->settings->warmUp([
            $versionKey => 1,
            'mobile_maintenance_enabled' => $defaults['mobile_maintenance_enabled'] ?? '0',
            'mobile_maintenance_message' => $defaults['mobile_maintenance_message'] ?? '',
            'mobile_require_gps' => $defaults['mobile_require_gps'] ?? '1',
            'mobile_login_emergency_enabled' => $defaults['mobile_login_emergency_enabled'] ?? '1',
        ]);

        return [
            'fnsuccess' => true,
            'config_version' => $this->configVersion(),
            'maintenance' => [
                'enabled' => $this->isMaintenanceMode(),
                'message' => $this->maintenanceMessage(),
            ],
            'field_rules' => [
                'require_gps' => $this->getBool('mobile_require_gps', true),
            ],
            'login' => [
                'emergency_manual_enabled' => $this->loginEmergencyManualEnabled(),
            ],
            'appver' => app(MobileAppVersionService::class)->current(),
        ];
    }

    public function isMaintenanceMode(): bool
    {
        return (bool) Cache::remember(
            self::MAINTENANCE_MODE_CACHE_KEY,
            now()->addSeconds(15),
            fn () => $this->getBool('mobile_maintenance_enabled', false)
        );
    }

    public function maintenanceMessage(): string
    {
        $defaults = (array) config('mobile.defaults', []);
        $msg = trim((string) $this->settings->get(
            'mobile_maintenance_message',
            $defaults['mobile_maintenance_message'] ?? ''
        ));

        return $msg !== '' ? $msg : 'ระบบปิดปรับปรุงชั่วคราว';
    }

    public function loginEmergencyManualEnabled(): bool
    {
        return $this->getBool('mobile_login_emergency_enabled', true);
    }

    public function userInTrainingMode(User $user): bool
    {
        return (bool) ($user->mobile_training_mode ?? false);
    }

    public function isDemoModeEnabled(): bool
    {
        return $this->getBool('mobile_demo_mode_enabled', false);
    }

    public function effectiveDemoForUser(User $user): bool
    {
        return $user->bypassesMobileEmployeeScope()
            || $this->userInTrainingMode($user)
            || $this->isDemoModeEnabled();
    }

    public function shouldBypassGpsForUser(User $user): bool
    {
        return $this->shouldBypassGps(
            $user->bypassesMobileEmployeeScope(),
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassProximityForUser(User $user): bool
    {
        // ข้ามตรวจระยะเฉพาะโหมดฝึก/ทดสอบ — ไม่ผูกกับ「อนุญาตเช็คอินนอกโรงกำจัด」
        // (ค่านั้นใช้ soft-allow เช็คอินเริ่มงานโรงกำจัดเท่านั้น ไม่ใช่เช็คอิน รพ.)
        return $this->shouldBypassProximity(
            $user->bypassesMobileEmployeeScope(),
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    /**
     * อนุญาตเช็คอินเริ่มงานนอกรัศมีโรงกำจัด — รายบุคคล override ค่าทั้งระบบ
     */
    public function allowOutsideFactoryCheckinForUser(User $user): bool
    {
        if ($this->userInTrainingMode($user)) {
            return true;
        }

        if ($user->mobile_allow_outside_factory_checkin !== null) {
            return (bool) $user->mobile_allow_outside_factory_checkin;
        }

        if ($this->userWorkRouteAllowsOutsideFactoryCheckin($user)) {
            return true;
        }

        if ($this->getBool('mobile_allow_outside_factory_checkin', false)) {
            return true;
        }

        return $this->shouldBypassProximity(
            false,
            $this->isDemoModeEnabled(),
            false,
        );
    }

    /**
     * สายงานที่ตั้งค่า «เช็คอินนอกโรงกำจัดได้» (วิ่งหลายจังหวัด)
     */
    public function userWorkRouteAllowsOutsideFactoryCheckin(User $user): bool
    {
        if (! SchemaCache::hasColumn('tb_parent_zone', 'mobile_allow_outside_factory_checkin')) {
            return false;
        }

        $user->loadMissing('workRoutes');

        return $user->workRoutes
            ->contains(fn ($route) => (bool) ($route->mobile_allow_outside_factory_checkin ?? false));
    }

    /**
     * สายงานขยะถุงโยน — ไม่บังคับสแกนถังขึ้นรถก่อนเดินทาง
     */
    public function userWorkRouteSkipsTankOnTruck(User $user): bool
    {
        if (! SchemaCache::hasColumn('tb_parent_zone', 'mobile_skip_tank_on_truck')) {
            return false;
        }

        $user->loadMissing('workRoutes');

        return $user->workRoutes
            ->contains(fn ($route) => (bool) ($route->mobile_skip_tank_on_truck ?? false));
    }

    /**
     * งานเก็บขนวันนี้ของพนักงานบังคับสแกนถังขึ้นรถหรือไม่
     *
     * @return bool|null true = มีงาน Y ต้องนำถังขึ้นรถ, false = งานวันนี้เป็น N/X ทั้งหมด, null = ไม่มีงานวันนี้
     */
    public function todayJobsRequireTankOnTruck(User $user): ?bool
    {
        if (! SchemaCache::hasTable('tb_transaction')
            || ! SchemaCache::hasColumn('tb_transaction', 'tankcar')
            || ! SchemaCache::hasColumn('tb_transaction', 'doc_date')) {
            return null;
        }

        $query = DB::table('tb_transaction as a')
            ->where('a.inactive', 0)
            ->whereDate('a.doc_date', now()->toDateString());

        MobileEmployeeTransactionScope::constrainForUser($query, $user, 'a');

        $tankcars = $query->pluck('a.tankcar');
        if ($tankcars->isEmpty()) {
            return null;
        }

        foreach ($tankcars as $tankcar) {
            if (TransactionCollectionMode::requiresDepartureTankScan(is_string($tankcar) ? $tankcar : null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * บังคับสแกนถังขึ้นรถก่อนเดินทาง —
     * 1) ดูงานเก็บขนวันนี้ของพนักงานก่อน (Y บังคับ, N/X ทั้งวันไม่บังคับ)
     * 2) ถ้าไม่มีงานวันนี้ ใช้ธงสายงานขยะโยน
     */
    public function requireTankOnTruckBeforeDepartureForUser(?User $user): bool
    {
        if (! $this->requireTankOnTruckBeforeDeparture()) {
            return false;
        }

        if ($user === null) {
            return true;
        }

        $todayRequires = $this->todayJobsRequireTankOnTruck($user);
        if ($todayRequires !== null) {
            return $todayRequires;
        }

        return ! $this->userWorkRouteSkipsTankOnTruck($user);
    }

    /**
     * บังคับสแกนถังขึ้นรถก่อนเดินทางตามรหัสพนักงาน (โหลด User จาก DB)
     */
    public function requireTankOnTruckBeforeDepartureForDriver(?int $driverUserId): bool
    {
        if ($driverUserId === null || $driverUserId < 1) {
            return $this->requireTankOnTruckBeforeDeparture();
        }

        return $this->requireTankOnTruckBeforeDepartureForUser(
            User::query()->find($driverUserId)
        );
    }

    /**
     * แสดงโรงกำจัดเริ่มงานทั้งหมดในแอป — รายบุคคล override ค่าทั้งระบบ
     */
    public function shouldShowAllStartWorkFactoriesForUser(User $user): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        if ($user->mobile_show_all_start_work_factories !== null) {
            return (bool) $user->mobile_show_all_start_work_factories;
        }

        return $this->getBool('mobile_show_all_start_work_factories', false);
    }

    public function shouldBypassCheckinGateForUser(User $user): bool
    {
        if (app(MobileFactoryOpsUserPolicy::class)->shouldExemptFromEmployeeCheckinGate($user)) {
            return true;
        }

        return $this->shouldBypassCheckinGate(
            $user->bypassesMobileEmployeeScope(),
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassWorkRouteScopeForUser(User $user): bool
    {
        return $this->shouldBypassWorkRouteScope(
            false,
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassBacklogGateForUser(User $user): bool
    {
        return $this->shouldBypassBacklogGate(
            $user->bypassesMobileEmployeeScope(),
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassScheduledDueGateForUser(User $user): bool
    {
        return $this->shouldBypassScheduledDueGate(
            $user->bypassesMobileEmployeeScope(),
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassDeparturePrerequisitesForUser(User $user): bool
    {
        if ($user->bypassesMobileEmployeeScope() || $this->userInTrainingMode($user)) {
            return true;
        }

        if (app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return true;
        }

        return $this->shouldBypassDeparturePrerequisites(
            false,
            $this->isDemoModeEnabled(),
            false,
        );
    }

    public function shouldBypassHardwareScanForUser(User $user): bool
    {
        return $this->shouldBypassHardwareScan(
            false,
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassManualWeightForUser(User $user): bool
    {
        return $this->shouldBypassManualWeight(
            false,
            $this->isDemoModeEnabled(),
            $this->userInTrainingMode($user),
        );
    }

    public function shouldBypassTankQrForUser(User $user): bool
    {
        if ($this->userInTrainingMode($user)) {
            return true;
        }

        return $this->shouldBypassTankQr(
            false,
            $this->isDemoModeEnabled(),
            false,
        );
    }

    public function shouldForceSignModesNoneForUser(User $user): bool
    {
        if ($this->userInTrainingMode($user)) {
            return false;
        }

        return $this->shouldForceSignModesNone(
            false,
            $this->isDemoModeEnabled(),
            false,
        );
    }

    public function shouldBypassEndDayEquipmentForUser(User $user): bool
    {
        if ($this->userInTrainingMode($user)) {
            return true;
        }

        return $this->shouldBypassEndDayEquipment(
            false,
            $this->isDemoModeEnabled(),
            false,
        );
    }

    /**
     * Effective skip-tank-QR: rules tab OR demo advanced override.
     */
    public function skipHospitalTankQrCheckForUser(User $user): bool
    {
        return $this->skipHospitalTankQrCheck() || $this->shouldBypassTankQrForUser($user);
    }

    /**
     * Effective require-equipment-return: rules tab unless demo/training bypasses it.
     */
    public function requireEquipmentReturnBeforeEndDayForUser(User $user): bool
    {
        // Deprecated: จบวันคืนอุปกรณ์ให้อัตโนมัติ — ไม่บังคับสแกนคืนอีกต่อไป
        return false;
    }

    /**
     * แสดงข้อความในแอปมือถือว่ามีการแจ้ง/ส่ง LINE ถึงลูกค้า
     * (เริ่มเดินทาง / เช็คอิน / เช็คเอาท์) — ไม่กระทบการส่ง LINE จริง
     */
    public function showLineCustomerNotices(): bool
    {
        return $this->getBool('mobile_show_line_customer_notices', false);
    }

    public function blockTodayWhenBacklogPending(): bool
    {
        return $this->getBool('mobile_block_today_when_backlog_pending', true);
    }

    public function blockTodayWhenScheduledDuePending(): bool
    {
        return $this->getBool('mobile_block_today_when_scheduled_due_pending', true);
    }

    public function skipHospitalTankQrCheck(): bool
    {
        return $this->getBool('mobile_skip_hospital_tank_qr_check', false);
    }

    /**
     * Morning car-load may only recirculate tanks used by this car on the previous day
     * (cold start: first calendar day of car use skips the lock).
     */
    public function requirePrevDayTankOnTruck(): bool
    {
        return $this->getBool('mobile_require_prev_day_tank_on_truck', false);
    }

    public function requirePrevDayTankOnTruckForUser(?User $user): bool
    {
        if (! $this->requirePrevDayTankOnTruck()) {
            return false;
        }

        if ($user === null) {
            return true;
        }

        if ($this->skipHospitalTankQrCheckForUser($user)) {
            return false;
        }

        if ($this->userInTrainingMode($user)) {
            return false;
        }

        return true;
    }

    /**
     * เมื่อเปิด = สแกนรถ/เครื่องชั่ง/ปริ๊นเตอร์/อินเวอร์เตอร์/ถัง ได้ข้ามสายงานที่ผูกไว้
     * ค่าเริ่มต้นปิด = ใช้ได้เฉพาะสายที่กำหนด (ยกเว้นรายการที่ไม่ได้ผูกสาย)
     */
    public function allowCrossRouteEquipment(): bool
    {
        if (! SchemaCache::hasTable('tb_app_settings')) {
            return false;
        }

        return $this->getBool('mobile_allow_cross_route_equipment', false);
    }

    public function requireEquipmentReturnBeforeEndDay(): bool
    {
        // Deprecated setting removed from admin UI — always off.
        return false;
    }

    public function requireEmployeeBeforeDeparture(): bool
    {
        return $this->getBool('mobile_require_employee_before_departure', true);
    }

    public function factoryOpsRequireEmployeeCheckin(): bool
    {
        return $this->getBool('mobile_factory_ops_require_employee_checkin', false);
    }

    public function requireCarBeforeDeparture(): bool
    {
        return $this->getBool('mobile_require_car_before_departure', true);
    }

    public function requireEquipmentBeforeDeparture(): bool
    {
        return $this->getBool('mobile_require_equipment_before_departure', false);
    }

    public function requireTankOnTruckBeforeDeparture(): bool
    {
        return $this->getBool('mobile_require_tank_on_truck_before_departure', false);
    }

    public function showCheckinPrepareFactorySelector(): bool
    {
        return $this->getBool('mobile_checkin_prepare_factory_selector_enabled', true);
    }

    public function hospitalCheckinRadiusKm(): float
    {
        return $this->getFloat('mobile_hospital_checkin_radius_km', 1.0);
    }

    public function factoryCheckinRadiusKm(): float
    {
        return $this->getFloat('mobile_factory_checkin_radius_km', 1.0);
    }

    /** อนุญาตเช็คอิน/เช็คเอาท์หน้างานนอกรัศมีโรงพยาบาล */
    public function allowOutsideHospitalCheckin(): bool
    {
        return $this->getBool('mobile_allow_outside_hospital_checkin', false);
    }

    /**
     * @return array<string, bool>
     */
    public function featureFlags(): array
    {
        $defaults = (array) config('mobile.defaults', []);
        $this->settings->warmUp($defaults);

        return [
            'menu_collection' => $this->getBool('mobile_menu_collection_enabled', true),
            'menu_factory' => $this->getBool('mobile_menu_factory_enabled', true),
            'menu_checkin_prepare' => $this->getBool('mobile_menu_checkin_prepare_enabled', true),
            'menu_tank_change' => $this->getBool('mobile_menu_tank_change_enabled', true),
            'menu_first_weight' => $this->getBool('mobile_menu_first_weight_enabled', true),
            'menu_factory_visit' => $this->getBool('mobile_menu_factory_visit_enabled', true),
            'menu_transfer_hub' => $this->getBool('mobile_menu_transfer_hub_enabled', true),
            'menu_transfer_haul' => $this->getBool('mobile_menu_transfer_haul_enabled', true),
            'menu_end_of_day' => $this->getBool('mobile_menu_end_of_day_enabled', true),
            'home_employee_profile' => $this->getBool('mobile_home_employee_profile_enabled', true),
        ];
    }

    /**
     * Payload for GET /api/mobile/config.
     *
     * @return array<string, mixed>
     */
    public function apiPayload(User $user, bool $profileSuperUser): array
    {
        $userId = (int) $user->id;
        if ($userId < 1) {
            return $this->buildApiPayload($user, $profileSuperUser);
        }

        $gen = (int) Cache::get(self::AUTH_PAYLOAD_GEN_KEY, 1);
        $cacheKey = 'mobile_auth_config_payload_v1:'.$gen.':'.$userId.':'.($profileSuperUser ? '1' : '0');

        $payload = Cache::remember(
            $cacheKey,
            now()->addSeconds(self::AUTH_PAYLOAD_TTL_SECONDS),
            fn () => $this->buildApiPayload($user, $profileSuperUser),
        );

        // สถานะสแกนก่อนเดินทางเปลี่ยนทุกครั้งที่เช็คอิน — ห้ามเสิร์ฟจาก cache
        return $this->withLiveDeparturePrerequisites($payload, $user);
    }

    /**
     * Overlay live scan/departure state onto a (possibly cached) auth config payload.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function withLiveDeparturePrerequisites(array $payload, User $user): array
    {
        $bypassDeparture = $this->shouldBypassDeparturePrerequisitesForUser($user);
        $departure = app(MobileDeparturePrerequisiteService::class);
        $requireTankOnTruck = $this->requireTankOnTruckBeforeDepartureForUser($user);

        if (! isset($payload['flags']) || ! is_array($payload['flags'])) {
            $payload['flags'] = [];
        }

        $payload['flags']['bypass_departure_prereqs'] = $bypassDeparture;
        $payload['flags']['require_tank_on_truck_before_departure'] = $requireTankOnTruck;
        $payload['flags']['skip_tank_on_truck'] = $this->requireTankOnTruckBeforeDeparture() && ! $requireTankOnTruck;
        $payload['departure_prerequisites'] = $bypassDeparture
            ? [
                'requirements' => $departure->requirementFlags((int) $user->id),
                'can_depart' => true,
                'missing' => [],
            ]
            : $departure->statusForDriver((int) $user->id);

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildApiPayload(User $user, bool $profileSuperUser): array
    {
        $defaults = (array) config('mobile.defaults', []);
        $this->settings->warmUp($defaults);

        $demoGlobal = $this->isDemoModeEnabled();
        $training = $this->userInTrainingMode($user);
        $effectiveDemo = $this->effectiveDemoForUser($user);
        $features = $this->featureFlags();
        $requireTankOnTruck = $this->requireTankOnTruckBeforeDepartureForUser($user);
        $checkinGate = app(MobileCheckinGateService::class);
        $departure = app(MobileDeparturePrerequisiteService::class);
        $bypassDeparture = $this->shouldBypassDeparturePrerequisitesForUser($user);

        $updatedAt = DB::table('tb_app_settings')
            ->whereIn('key', array_merge(array_keys($defaults), [(string) config('mobile.config_version_key')]))
            ->max('updated_at');

        $layoutRaw = $this->homeLayout->resolveForUser($user);
        $homeLayout = MobileHomeLayoutDefinition::toApiPayload(
            $layoutRaw['code'],
            $layoutRaw['name'],
            $layoutRaw,
            $features,
        );

        return [
            'fnsuccess' => true,
            'config_version' => $this->configVersion(),
            'updated_at' => $updatedAt ? (string) $updatedAt : now()->toIso8601String(),
            'appver' => app(MobileAppVersionService::class)->current(),
            'home_layout' => $homeLayout,
            'flags' => [
                'demo_mode_active' => $demoGlobal,
                'maintenance_enabled' => $this->isMaintenanceMode(),
                'require_gps' => $this->getBool('mobile_require_gps', true),
                'hospital_checkin_radius_km' => $this->hospitalCheckinRadiusKm(),
                'factory_checkin_radius_km' => $this->factoryCheckinRadiusKm(),
                'checkin_gate_mode' => $checkinGate->mode(),
                'checkin_stale_hours' => $checkinGate->staleHours(),
                'factory_ops_require_employee_checkin' => $this->factoryOpsRequireEmployeeCheckin(),
                'show_environment_banner' => $demoGlobal
                    && $this->getBool('mobile_show_environment_banner', false),
                'bypass_gps' => $this->shouldBypassGpsForUser($user),
                'bypass_proximity' => $this->shouldBypassProximityForUser($user),
                'allow_outside_factory_checkin' => $this->allowOutsideFactoryCheckinForUser($user),
                'allow_outside_hospital_checkin' => $this->allowOutsideHospitalCheckin(),
                'show_all_start_work_factories' => $this->shouldShowAllStartWorkFactoriesForUser($user),
                'bypass_checkin_gate' => $this->shouldBypassCheckinGateForUser($user),
                'bypass_backlog_gate' => $this->shouldBypassBacklogGateForUser($user),
                'bypass_scheduled_due_gate' => $this->shouldBypassScheduledDueGateForUser($user),
                'bypass_work_route_scope' => $this->shouldBypassWorkRouteScopeForUser($user),
                'bypass_hardware_scan' => $this->shouldBypassHardwareScanForUser($user),
                'bypass_manual_weight' => $this->shouldBypassManualWeightForUser($user),
                'bypass_departure_prereqs' => $bypassDeparture,
                'bypass_tank_qr' => $this->shouldBypassTankQrForUser($user),
                'force_sign_modes_none' => $this->shouldForceSignModesNoneForUser($user),
                'bypass_end_day_equipment' => $this->shouldBypassEndDayEquipmentForUser($user),
                'block_today_when_backlog_pending' => $this->blockTodayWhenBacklogPending(),
                'block_today_when_scheduled_due_pending' => $this->blockTodayWhenScheduledDuePending(),
                'skip_hospital_tank_qr_check' => $this->skipHospitalTankQrCheckForUser($user),
                'require_prev_day_tank_on_truck' => $this->requirePrevDayTankOnTruckForUser($user),
                'allow_cross_route_equipment' => $this->allowCrossRouteEquipment(),
                'require_equipment_return_before_end_day' => $this->requireEquipmentReturnBeforeEndDayForUser($user),
                'require_employee_before_departure' => $this->requireEmployeeBeforeDeparture(),
                'require_car_before_departure' => $this->requireCarBeforeDeparture(),
                'require_equipment_before_departure' => $this->requireEquipmentBeforeDeparture(),
                'require_tank_on_truck_before_departure' => $requireTankOnTruck,
                'skip_tank_on_truck' => $this->requireTankOnTruckBeforeDeparture() && ! $requireTankOnTruck,
                'show_checkin_prepare_factory_selector' => $this->showCheckinPrepareFactorySelector(),
                'show_line_customer_notices' => $this->showLineCustomerNotices(),
                'client_logging_enabled' => app(MobileAppLoggingService::class)->clientLoggingEnabled(),
            ],
            'departure_prerequisites' => $bypassDeparture
                ? [
                    'requirements' => $departure->requirementFlags((int) $user->id),
                    'can_depart' => true,
                    'missing' => [],
                ]
                : $departure->statusForDriver((int) $user->id),
            'features' => $features,
            'messages' => [
                'maintenance' => $this->maintenanceMessage(),
                'environment_banner' => trim((string) $this->settings->get(
                    'mobile_environment_banner_text',
                    $defaults['mobile_environment_banner_text'] ?? 'โหมดทดสอบ'
                )),
            ],
            'user_overrides' => [
                'training_mode' => $training,
                'effective_demo' => $effectiveDemo,
                'mobile_super_user' => $profileSuperUser,
                'can_resolve_backlog' => BacklogResolutionPolicy::canResolve($user),
                'allow_outside_factory_checkin' => $this->triStateOverrideLabel($user->mobile_allow_outside_factory_checkin),
                'show_all_start_work_factories' => $this->triStateOverrideLabel($user->mobile_show_all_start_work_factories),
            ],
            'sign_modes' => $this->shouldForceSignModesNoneForUser($user)
                ? [
                    'tes' => MobileSignModeService::MODE_NONE,
                    'customer' => MobileSignModeService::MODE_NONE,
                    'fac' => MobileSignModeService::MODE_NONE,
                ]
                : app(MobileSignModeService::class)->toApiPayload(),
        ];
    }

    public function shouldBypassGps(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($profileSuperUser || $trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_gps', true);
    }

    public function shouldBypassProximity(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_proximity', true);
    }

    public function shouldBypassCheckinGate(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($profileSuperUser || $trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_checkin_gate', true);
    }

    public function shouldBypassBacklogGate(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($profileSuperUser || $trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_backlog_gate', false);
    }

    public function shouldBypassScheduledDueGate(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($profileSuperUser || $trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_scheduled_due_gate', false);
    }

    public function shouldBypassWorkRouteScope(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        // Demo ทั้งระบบ / ฝึกอบรมรายคน ไม่ขยายรายการทุกสายงาน
        // พนักงานเห็นเฉพาะงานหรือสายงานของตัวเอง · Super Admin ใช้ bypassesMobileEmployeeScope()
        return false;
    }

    public function shouldBypassHardwareScan(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_hardware_scan', true);
    }

    public function shouldBypassManualWeight(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_manual_weight', true);
    }

    public function shouldBypassDeparturePrerequisites(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($profileSuperUser || $trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_departure_prereqs', true);
    }

    public function shouldBypassTankQr(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_tank_qr', true);
    }

    public function shouldForceSignModesNone(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_force_sign_modes_none', false);
    }

    public function shouldBypassEndDayEquipment(bool $profileSuperUser, ?bool $demoGlobal = null, bool $trainingMode = false): bool
    {
        if ($trainingMode) {
            return true;
        }
        $demo = $demoGlobal ?? $this->isDemoModeEnabled();
        if (! $demo) {
            return false;
        }

        return $this->getBool('mobile_demo_bypass_end_day_equipment', false);
    }

    public function configVersion(): int
    {
        return max(1, $this->settings->getInt(
            (string) config('mobile.config_version_key', 'mobile_config_version'),
            1
        ));
    }

    public function touchConfigVersion(): void
    {
        $this->bumpConfigVersion();
    }

    private function bumpConfigVersion(): void
    {
        $key = (string) config('mobile.config_version_key', 'mobile_config_version');
        $next = $this->configVersion() + 1;
        $this->settings->set($key, (string) $next);
        $this->forgetPublicConfigCache();
    }

    public function forgetPublicConfigCache(): void
    {
        Cache::forget(self::PUBLIC_PAYLOAD_CACHE_KEY);
        Cache::forget(self::MAINTENANCE_MODE_CACHE_KEY);
        $gen = (int) Cache::get(self::AUTH_PAYLOAD_GEN_KEY, 1);
        Cache::forever(self::AUTH_PAYLOAD_GEN_KEY, $gen + 1);
    }

    private function getBool(string $key, bool $default): bool
    {
        $raw = $this->settings->get($key, $default ? '1' : '0');
        if ($raw === null) {
            return $default;
        }

        return in_array((string) $raw, ['1', 'true', 'yes'], true);
    }

    private function getInt(string $key, int $default): int
    {
        return $this->settings->getInt($key, $default);
    }

    private function getFloat(string $key, float $default): float
    {
        $raw = $this->settings->get($key, (string) $default);

        return is_numeric($raw) ? (float) $raw : $default;
    }

    private function boolToStored(mixed $value): string
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
    }

    private function triStateOverrideLabel(?bool $value): string
    {
        if ($value === null) {
            return 'inherit';
        }

        return $value ? '1' : '0';
    }
}
