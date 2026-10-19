<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\FeedbackTicketActivity;
use App\Models\MyUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogRecorder
{
    /** @var list<string> */
    protected static array $excludedModels = [
        AuditLog::class,
        MyUser::class,
        // Timeline ของเคสคือ audit อยู่แล้ว — ไม่ต้องเขียน tb_audit_logs ซ้ำทุกแถว
        FeedbackTicketActivity::class,
    ];

    /** @var list<string> */
    protected static array $sensitiveKeys = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    /** @var list<string> */
    protected static array $ignoredChangeKeys = [
        'updated_at',
        'created_at',
        'update_by',
        'updated_by',
    ];

    public static function isEnabled(): bool
    {
        return AuditLog::$recordingEnabled;
    }

    public static function canRecordHttp(): bool
    {
        return self::isEnabled()
            && auth()->check()
            && ! app()->runningInConsole();
    }

    public static function shouldRecord(Model $model): bool
    {
        if (! self::isEnabled()) {
            return false;
        }

        if (in_array($model::class, self::$excludedModels, true)) {
            return false;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function modelSnapshot(Model $model, array $extra = []): array
    {
        $snapshot = [
            'attributes' => self::auditableAttributes($model),
        ];

        if ($extra !== []) {
            $snapshot['extra'] = self::sanitize($extra);
        }

        return $snapshot;
    }

    /**
     * Snapshot ก่อน save — ใช้ค่าเดิมจาก DB ไม่ใช่ attribute ที่ merge แล้ว
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public static function modelSnapshotFromOriginal(Model $model, array $extra = []): array
    {
        $snapshot = [
            'attributes' => self::sanitize(
                collect($model->getOriginal())
                    ->except(array_merge(
                        $model->getHidden(),
                        self::$sensitiveKeys,
                    ))
                    ->all()
            ),
        ];

        if ($extra !== []) {
            $snapshot['extra'] = self::sanitize($extra);
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function recordModelCreate(Model $model, array $extra = []): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        self::safe(fn () => AuditLog::logCreate(
            $model,
            self::description($model, 'create'),
            self::modelSnapshot($model, $extra),
        ));
    }

    /**
     * @param  array<string, mixed>  $before  จาก modelSnapshot()
     * @param  array<string, mixed>  $extra  ค่าเสริมหลังบันทึก (เช่น pivot)
     */
    public static function recordModelUpdate(Model $model, array $before, array $extra = []): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $after = self::modelSnapshot($model, $extra);

        if ($before === $after) {
            return;
        }

        self::safe(fn () => AuditLog::logUpdate(
            $model,
            $before,
            self::description($model, 'update'),
            $after,
        ));
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public static function recordModelDelete(Model $model, array $snapshot): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        self::safe(fn () => AuditLog::logDelete(
            $model,
            self::description($model, 'delete'),
            $snapshot,
        ));
    }

    /** @return array<string, mixed> */
    public static function userSnapshot(User $user): array
    {
        $user->loadMissing(['roles', 'departments', 'workRoutes']);

        return self::modelSnapshot($user, [
            'role_id' => (int) ($user->roles->first()?->id ?? 0) ?: null,
            'department_ids' => $user->departments->pluck('dep_id')->map(fn ($id) => (string) $id)->sort()->values()->all(),
            'route_zone_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(),
        ]);
    }

    /** @param  array<string, mixed>  $before */
    public static function recordUserUpdate(User $user, array $before): void
    {
        $user->loadMissing(['roles', 'departments', 'workRoutes']);
        self::recordModelUpdate($user, $before, [
            'role_id' => (int) ($user->roles->first()?->id ?? 0) ?: null,
            'department_ids' => $user->departments->pluck('dep_id')->map(fn ($id) => (string) $id)->sort()->values()->all(),
            'route_zone_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(),
        ]);
    }

    public static function recordUserCreate(User $user): void
    {
        $user->loadMissing(['roles', 'departments', 'workRoutes']);
        self::recordModelCreate($user, [
            'role_id' => (int) ($user->roles->first()?->id ?? 0) ?: null,
            'department_ids' => $user->departments->pluck('dep_id')->map(fn ($id) => (string) $id)->sort()->values()->all(),
            'route_zone_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(),
        ]);
    }

    /** @param  array<string, mixed>  $snapshot */
    public static function recordUserDelete(User $user, array $snapshot): void
    {
        self::recordModelDelete($user, $snapshot);
    }

    /** @deprecated ใช้ recordModelCreate แทน */
    public static function recordCreated(Model $model): void
    {
        self::recordModelCreate($model);
    }

    /** @deprecated ใช้ recordModelUpdate แทน */
    public static function recordUpdated(Model $model, ?array $pending = null): void
    {
        if ($pending !== null && isset($pending['before'])) {
            self::recordModelUpdate($model, $pending['before']);

            return;
        }

        self::recordModelUpdate($model, self::modelSnapshot($model));
    }

    /** @deprecated ใช้ recordModelDelete แทน */
    public static function recordDeleted(Model $model): void
    {
        self::recordModelDelete($model, self::modelSnapshot($model));
    }

    /**
     * @param  array<string, mixed>|null  $newValues
     */
    public static function description(Model $model, string $action, ?array $newValues = null): string
    {
        $label = self::modelLabel($model);
        $name = self::displayName($model, $newValues);
        $id = $model->getKey();

        return match ($action) {
            'create' => 'สร้าง'.$label.($name ? " ({$name})" : '')." #{$id}",
            'update' => 'แก้ไข'.$label.($name ? " ({$name})" : '')." #{$id}",
            'delete' => 'ลบ'.$label.($name ? " ({$name})" : '')." #{$id}",
            'view' => 'ดู'.$label.($name ? " ({$name})" : '')." #{$id}",
            default => ucfirst($action).' '.$label." #{$id}",
        };
    }

    public static function recordView(Model $model, ?string $routeName = null): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $dedupeKey = 'audit:view:'.auth()->id().':'.class_basename($model).':'.$model->getKey().':'.($routeName ?? '');

        if (cache()->has($dedupeKey)) {
            return;
        }

        cache()->put($dedupeKey, true, now()->addSeconds(45));

        self::safe(fn () => AuditLog::logView(
            $model,
            self::description($model, 'view'),
        ));
    }

    public static function recordPageAccess(string $routeName, string $pageLabel): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $dedupeKey = 'audit:access:'.auth()->id().':'.$routeName;
        if (cache()->has($dedupeKey)) {
            return;
        }

        cache()->put($dedupeKey, true, now()->addSeconds(45));

        self::safe(fn () => AuditLog::logActivity(
            'access',
            'เข้าหน้า'.$pageLabel,
            ['route' => $routeName],
        ));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public static function recordExport(string $module, array $filters = []): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $meta = ['module' => $module];
        if ($filters !== []) {
            $meta['filters'] = $filters;
        }

        self::safe(fn () => AuditLog::logActivity(
            'export',
            'ส่งออกข้อมูล'.self::thaiModuleLabel($module),
            $meta,
        ));
    }

    /**
     * @param  list<int>  $ids
     * @param  list<array<string, mixed>>  $skipped
     */
    public static function recordBulk(string $module, string $bulkAction, int $processed, array $ids, array $skipped = []): void
    {
        if (! self::canRecordHttp() || $processed === 0) {
            return;
        }

        $verbs = ['suspend' => 'ระงับ', 'activate' => 'เปิดใช้งาน', 'delete' => 'ลบ'];
        $verb = $verbs[$bulkAction] ?? $bulkAction;

        self::safe(fn () => AuditLog::logActivity(
            'bulk',
            $verb.'ข้อมูล'.self::thaiModuleLabel($module)." {$processed} รายการ",
            [
                'module' => $module,
                'bulk_action' => $bulkAction,
                'processed' => $processed,
                'ids' => array_slice($ids, 0, 100),
                'skipped_count' => count($skipped),
            ],
        ));
    }

    public static function recordLoginFailed(string $identifier, string $reason): void
    {
        if (! self::isEnabled() || app()->runningInConsole()) {
            return;
        }

        self::safe(fn () => AuditLog::logActivity(
            'login_failed',
            'เข้าสู่ระบบไม่สำเร็จ: '.$reason,
            [
                'identifier' => self::sanitizeIdentifier($identifier),
                'reason' => $reason,
            ],
            null,
            null,
        ));
    }

    public static function recordAccountLocked(string $identifier, int $maxAttempts, int $lockoutMinutes): void
    {
        if (! self::isEnabled() || app()->runningInConsole()) {
            return;
        }

        self::safe(fn () => AuditLog::logActivity(
            'account_locked',
            'ล็อกการเข้าสู่ระบบชั่วคราวหลังลองผิดหลายครั้ง',
            [
                'identifier' => self::sanitizeIdentifier($identifier),
                'max_attempts' => $maxAttempts,
                'lockout_minutes' => $lockoutMinutes,
            ],
            null,
            null,
        ));
    }

    public static function recordPasswordChange(Model $user): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        self::safe(fn () => AuditLog::logActivity(
            'password_change',
            'เปลี่ยนรหัสผ่าน'.self::modelLabel($user).' #'.$user->getKey(),
            null,
            $user,
        ));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function recordWorkflow(string $action, string $routeName, ?Model $model = null, array $meta = []): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $labels = [
            'generate_qr' => 'สร้าง QR Code',
            'rotate_qr' => 'เปลี่ยน QR Code พนักงาน',
            'print_qr' => 'พิมพ์ QR Code',
            'feedback_create' => 'ส่งข้อเสนอแนะ/รายงานปัญหา',
            'feedback_update' => 'อัปเดตข้อเสนอแนะ',
            'feedback_attachment_delete' => 'ลบไฟล์แนบข้อเสนอแนะ',
            'feedback_auto_close' => 'ปิดเคสคำขออัตโนมัติ (ไม่มีการตอบกลับจากผู้แจ้ง)',
            'region_create' => 'สร้างภูมิภาค',
            'route_create' => 'สร้างสายงาน',
            'request_edit' => 'ขอแก้ไขรายการขนส่ง',
            'approve_edit' => 'อนุมัติแก้ไขรายการขนส่ง',
            'complete_edit' => 'แก้ไขรายการขนส่งเสร็จสิ้น',
            'factory_cargo_edit' => 'แก้ไขน้ำหนักบรรทุกที่โรงกำจัด',
            'factory_weight_edit_request' => 'ขอแก้ไขน้ำหนักที่โรงกำจัด',
            'factory_visit_reopen_for_edit' => 'เปิดแก้ไขรายการหลังอนุมัติรับมอบ',
            'factory_visit_approve' => 'อนุมัติรับมอบที่โรงกำจัด',
            'transaction_detail_create' => 'เพิ่มรายละเอียดการขนส่ง',
            'transaction_detail_update' => 'แก้ไขรายละเอียดการขนส่ง',
            'transaction_detail_delete' => 'ลบรายละเอียดการขนส่ง',
            'transaction_signature' => 'บันทึกลายเซ็นรายการขนส่ง',
            'toggle_status' => 'สลับสถานะใช้งาน',
            'clear_cache' => 'ล้างแคชระบบ',
            'export_data' => 'ส่งออกข้อมูลผู้ใช้ (JSON)',
            'clear_data' => 'ล้างข้อมูลการตั้งค่าในเซสชัน',
            'settings_update' => 'บันทึกการตั้งค่าระบบ',
            'optimize_clear' => 'ล้างแคชและเพิ่มประสิทธิภาพระบบ',
            'clear_logs' => 'ล้างไฟล์ log แอปพลิเคชัน',
            'archive_transactions' => 'จัดเก็บรายการขนส่งเก่า',
            'backlog_resolve_batch' => 'จัดการงานค้าง (ชุด)',
            'backlog_resolve_cancel' => 'ยกเลิกงานค้าง',
            'backlog_resolve_merge' => 'รวม/เลื่อนงานค้าง',
            'document_download' => 'ดาวน์โหลดเอกสารสัญญาโรงพยาบาล',
            'line_recipient_add' => 'เพิ่มผู้รับแจ้ง LINE โรงพยาบาล',
            'line_recipient_remove' => 'ลบผู้รับแจ้ง LINE โรงพยาบาล',
        ];

        $description = $labels[$action] ?? $action;
        if ($model instanceof Model) {
            $description .= ' #'.$model->getKey();
        }

        $payload = array_merge(['route' => $routeName], $meta);

        self::safe(fn () => AuditLog::logActivity($action, $description, $payload, $model));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public static function recordBackup(string $operation, array $meta = []): void
    {
        if (! self::canRecordHttp()) {
            return;
        }

        $labels = [
            'create' => 'สร้างไฟล์สำรองข้อมูล',
            'download' => 'ดาวน์โหลดไฟล์สำรองข้อมูล',
            'delete' => 'ลบไฟล์สำรองข้อมูล',
            'view' => 'ดูรายละเอียดไฟล์สำรองข้อมูล',
        ];

        self::safe(fn () => AuditLog::logActivity(
            'backup',
            $labels[$operation] ?? 'จัดการสำรองข้อมูล',
            array_merge(['operation' => $operation], $meta),
        ));
    }

    public static function thaiModuleLabel(string $module): string
    {
        return match ($module) {
            'users', 'พนักงาน' => 'ผู้ใช้',
            'vehicles', 'cars' => 'ยานพาหนะ',
            'hospitals' => 'โรงพยาบาล',
            'transactions' => 'รายการขนส่ง',
            'tanks' => 'ถัง/QR',
            'printers' => 'เครื่องพิมพ์',
            'scales' => 'เครื่องชั่ง',
            'inverters' => 'อินเวอร์เตอร์',
            'parent-zones' => 'ภูมิภาค/สายงาน',
            'feedback' => 'ข้อเสนอแนะ',
            'factories' => 'โรงกำจัด',
            'suppliers' => 'ตัวแทนจำหน่าย',
            'waste-types', 'waste types' => 'ประเภทมูลฝอย',
            'roles' => 'บทบาท',
            'qr-codes', 'qr codes' => 'QR Code',
            'ภูมิภาค' => 'ภูมิภาค',
            'สายงาน' => 'สายงาน',
            'รายงาน' => 'รายงาน',
            default => $module,
        };
    }

    protected static function sanitizeIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return $identifier;
        }

        return Str::limit($identifier, 80, '…');
    }

    public static function modelLabel(Model $model): string
    {
        return match (class_basename($model)) {
            'User' => 'ผู้ใช้',
            'Hospital' => 'โรงพยาบาล',
            'HospitalLineRecipient' => 'ผู้รับแจ้ง LINE (โรงพยาบาล)',
            'Factory' => 'โรงกำจัด',
            'Supplier' => 'ตัวแทนจำหน่าย',
            'WasteType' => 'ประเภทมูลฝอย',
            'ParentZone' => 'ภูมิภาค/สายงาน',
            'Role' => 'บทบาท',
            'Department' => 'แผนก',
            'Car' => 'ยานพาหนะ',
            'Transaction' => 'รายการขนส่ง',
            'TransactionDtl' => 'รายละเอียดการขนส่ง',
            'Scale' => 'เครื่องชั่ง',
            'Printer' => 'เครื่องพิมพ์',
            'Inverter' => 'อินเวอร์เตอร์',
            'TankQrcode' => 'QR Code',
            'ItemQrcode' => 'QR Code',
            'HospitalContract' => 'สัญญาโรงพยาบาล',
            'FeedbackTicket' => 'ข้อเสนอแนะ',
            'FeedbackTicketAttachment' => 'ไฟล์แนบข้อเสนอแนะ',
            'TransactionSign' => 'ลายเซ็นรายการขนส่ง',
            'Notification' => 'การแจ้งเตือน',
            'AppVersion' => 'เวอร์ชันแอป',
            'Checkin' => 'เช็คอิน',
            'BuyItem' => 'รายการซื้อ',
            'ItemGroup' => 'กลุ่มสินค้า',
            'QrcodePrefix' => 'คำนำหน้า QR',
            default => class_basename($model),
        };
    }

    /**
     * @param  array<string, mixed>|null  $values
     */
    public static function displayName(Model $model, ?array $values = null): ?string
    {
        $source = $values ?? $model->getAttributes();

        foreach ([
            'full_name', 'name', 'title', 'uname', 'hospital_name', 'factory_name', 'shot_name',
            'supplier_name', 'dep_name', 'role_name', 'waste_name', 'car_no', 'doc_no', 'subject',
            'parent_zone_name', 'parent_zone_code',
        ] as $key) {
            if (! empty($source[$key]) && is_scalar($source[$key])) {
                return (string) $source[$key];
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function auditableAttributes(Model $model): array
    {
        return self::sanitize(
            collect($model->getAttributes())
                ->except(array_merge(
                    $model->getHidden(),
                    self::$sensitiveKeys,
                ))
                ->all()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function attributesForCreate(Model $model): array
    {
        return self::auditableAttributes($model);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitize(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array($key, self::$sensitiveKeys, true)
                || Str::endsWith($key, ['_token', '_secret', '_password'])) {
                $data[$key] = '[hidden]';

                continue;
            }

            if (is_string($value) && strlen($value) > 2000) {
                $data[$key] = Str::limit($value, 2000, '…');
            }
        }

        return $data;
    }

    protected static function safe(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
