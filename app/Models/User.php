<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\NormalizesUserIdentifiers;
use App\Models\Concerns\ReadsPartialAttributes;
use App\Support\MobileDeviceId;
use App\Support\MobileLoginMode;
use App\Support\UserIdentifierNormalizer;
use App\Support\UserWorkRoutePolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, NormalizesUserIdentifiers, Notifiable, ReadsPartialAttributes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'tb_user';

    /**
     * Columns needed for display name, avatar, and identity labels.
     * Use with eager loads: User::IDENTITY_COLUMNS
     *
     * @var list<string>
     */
    public const IDENTITY_COLUMNS = [
        'id',
        'full_name',
        'uname',
        'user_code',
        'user_img',
    ];

    /** Eager-load constraint string, e.g. user:id,full_name,... */
    public static function identityEager(string $relation = 'user'): string
    {
        return $relation.':'.implode(',', self::IDENTITY_COLUMNS);
    }

    /**
     * Get the name of the unique identifier for the user.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'id';
    }

    /**
     * Get the name attribute for authentication.
     *
     * @return string
     */
    public function getNameAttribute()
    {
        return $this->full_name ?: $this->uname;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'email',
        'password',
        'remember_token',
        'inactive',
        'uname',
        'full_name',
        'phone',
        'note',
        'user_img',
        'user_level',
        'user_code',
        'qrcode',
        'buy_id',
        'update_by',
        'gen_lot',
        'seq',
        'old_uid',
        'mobile_training_mode',
        'mobile_allow_outside_factory_checkin',
        'mobile_show_all_start_work_factories',
        'mobile_device_id',
        'mobile_login_mode',
        'mobile_device_note',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'mfa_secret',
        'mfa_recovery_codes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'inactive' => 'integer',
            'buy_id' => 'integer',
            'update_by' => 'integer',
            'seq' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'mobile_training_mode' => 'boolean',
            'mobile_allow_outside_factory_checkin' => 'boolean',
            'mobile_show_all_start_work_factories' => 'boolean',
            'mfa_secret' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'mfa_recovery_codes' => 'encrypted:array',
        ];
    }

    public function hasMfaEnabled(): bool
    {
        return $this->mfa_confirmed_at !== null
            && is_string($this->mfa_secret)
            && $this->mfa_secret !== '';
    }

    /**
     * Get the department that the user belongs to.
     */
    public function department()
    {
        return $this->belongsTo(Department::class, 'user_level', 'dep_id');
    }

    /**
     * แผนกหลายรายการ (user_level ยังเก็บแผนกหลักรายการแรกเพื่อความเข้ากันได้กับโค้ดเดิม)
     */
    public function departments()
    {
        return $this->belongsToMany(
            Department::class,
            'tb_user_department',
            'user_id',
            'dep_id',
            'id',
            'dep_id'
        )->withTimestamps();
    }

    /**
     * สายงานที่พนักงานรับผิดชอบ (ระดับสายภายใต้ภูมิภาค) — ใช้กรองข้อมูลในแอปมือถือ
     */
    public function workRoutes()
    {
        return $this->belongsToMany(
            ParentZone::class,
            'tb_user_parent_zone',
            'user_id',
            'parent_zone_id'
        )->withTimestamps();
    }

    /**
     * โรงกำจัดที่กำหนดให้พนักงานเช็คอินเริ่มงาน (เก็บขน/ขับรถ)
     */
    public function assignedFactories()
    {
        return $this->belongsToMany(
            Factory::class,
            'tb_user_factory',
            'user_id',
            'factory_id'
        )->withTimestamps();
    }

    /**
     * @return list<int>
     */
    public function assignedFactoryIds(): array
    {
        $this->loadMissing('assignedFactories');

        return $this->assignedFactories->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * @return list<int>
     */
    public function workRouteIds(): array
    {
        $this->loadMissing('workRoutes');

        return $this->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * รหัสแผนกทั้งหมด (tb_user_department + user_level หลัก)
     *
     * @return list<string>
     */
    public function departmentIds(): array
    {
        $this->loadMissing('departments');
        $ids = $this->departments->pluck('dep_id')
            ->map(fn ($id) => trim((string) $id))
            ->filter(fn ($id) => $id !== '')
            ->values()
            ->all();

        $primaryLevel = $this->attributeIfLoaded('user_level');
        if ($ids === [] && $primaryLevel !== null && trim((string) $primaryLevel) !== '') {
            $ids = [trim((string) $primaryLevel)];
        }

        return array_values(array_unique($ids));
    }

    /**
     * ตำแหน่งปัจจุบันบังคับให้เลือกสายงานหรือไม่
     */
    public function requiresWorkRoutes(): bool
    {
        $this->loadMissing('departments');
        $depIds = $this->departments->pluck('dep_id')->all();
        $primaryLevel = $this->attributeIfLoaded('user_level');
        if ($depIds === [] && $primaryLevel !== null && trim((string) $primaryLevel) !== '') {
            $depIds = [(string) trim((string) $primaryLevel)];
        }

        return UserWorkRoutePolicy::departmentIdsRequireRoutes($depIds);
    }

    /**
     * Get the roles that belong to the user.
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'tb_user_roles', 'user_id', 'role_id');
    }

    /**
     * Active roles only (inactive = 0). Real relation so refresh()/load() stay safe.
     */
    public function activeRoles()
    {
        $roleTable = $this->roles()->getRelated()->getTable();

        return $this->belongsToMany(Role::class, 'tb_user_roles', 'user_id', 'role_id')
            ->where($roleTable.'.inactive', 0);
    }

    public function feedbackTickets()
    {
        return $this->hasMany(FeedbackTicket::class, 'user_id');
    }

    /**
     * บทบาทที่ยังใช้งาน (inactive = 0) โหลดครั้งเดียวต่อ request เพื่อลด query ซ้ำ
     *
     * @return Collection<int, Role>
     */
    protected function cachedActiveRoles(): Collection
    {
        if ($this->relationLoaded('activeRoles')) {
            return $this->getRelation('activeRoles');
        }

        // Legacy cache key from older setRelation('active_roles') — do not treat as
        // a loadable relation (refresh() would otherwise call undefined active_roles()).
        if (array_key_exists('active_roles', $this->relations)) {
            return $this->getRelation('active_roles');
        }

        if ($this->relationLoaded('roles')) {
            return $this->roles
                ->filter(fn (Role $role) => (int) $role->inactive === 0)
                ->values();
        }

        $this->loadMissing('activeRoles');

        return $this->getRelation('activeRoles');
    }

    public function isAdmin(): bool
    {
        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);

        return $this->cachedActiveRoles()->contains(
            fn (Role $role) => in_array($role->name, $adminNames, true)
        );
    }

    /**
     * แอปมือถือ: Admin / System Admin เห็นและทำรายการได้ทั้งหมด (ไม่กรองตามคนขับ)
     */
    public function bypassesMobileEmployeeScope(): bool
    {
        return $this->isAdmin();
    }

    /**
     * จำนวนผู้ใช้ที่มีบทบาท Admin/System Admin (active)
     */
    public static function countWebAdmins(): int
    {
        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);

        return static::query()
            ->whereHas('roles', function ($q) use ($adminNames) {
                $q->whereIn('name', $adminNames)
                    ->where('inactive', 0);
            })
            ->count();
    }

    /**
     * ระดับสูงสุดของบทบาทที่ active (ใช้เปรียบเทียบลำดับชั้นในหน้าเว็บ)
     */
    public function webRoleHierarchyLevel(): int
    {
        if ($this->isAdmin()) {
            return PHP_INT_MAX;
        }

        $max = (int) config('role_hierarchy.no_role_level', 0);

        foreach ($this->cachedActiveRoles() as $role) {
            $max = max($max, (int) ($role->hierarchy_level ?? 0));
        }

        return $max;
    }

    /**
     * จัดการข้อมูลผู้ใช้เป้าหมายในหน้าเว็บ (แก้ไข ระงับ ลบ ฯลฯ)
     */
    public function canWebManageWebUser(User $target): bool
    {
        if ($this->id === $target->id) {
            return true;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if ($target->hasPrivilegedWebRole()) {
            return false;
        }

        return $this->webRoleHierarchyLevel() >= $target->webRoleHierarchyLevel();
    }

    /**
     * กำหนดหรือเปลี่ยนบทบาทให้ผู้อื่นในฟอร์มพนักงานได้หรือไม่
     */
    public function canAssignUserRoles(): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->hasWebPermission('users_assign_roles');
    }

    /**
     * มอบหรือกำหนดบทบาทนี้ให้ผู้อื่นได้หรือไม่ (สร้าง/แก้ไขผู้ใช้)
     */
    public function canAssignWebRole(Role $role): bool
    {
        if (! $this->canAssignUserRoles()) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isPrivilegedWebRole($role)) {
            return false;
        }

        $roleLevel = (int) ($role->hierarchy_level ?? 0);

        return $this->webRoleHierarchyLevel() >= $roleLevel;
    }

    /**
     * บทบาทระดับผู้ดูแลระบบ (มอบได้เฉพาะแอดมิน)
     */
    public function isPrivilegedWebRole(Role $role): bool
    {
        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);

        return in_array($role->name, $adminNames, true);
    }

    /**
     * ผู้ใช้เป้าหมายมีบทบาทระดับผู้ดูแลระบบหรือไม่
     */
    public function hasPrivilegedWebRole(): bool
    {
        return $this->cachedActiveRoles()->contains(
            fn (Role $role) => $this->isPrivilegedWebRole($role)
        );
    }

    public function isSameUser(User $other): bool
    {
        return (int) $this->id === (int) $other->id;
    }

    /**
     * มอบหรือเปลี่ยนแผนก/ตำแหน่งให้ผู้ใช้เป้าหมายได้หรือไม่ (ห้ามยกระดับตัวเอง)
     */
    public function canAssignDepartmentsToUser(User $target): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isSameUser($target)) {
            return false;
        }

        return $this->hasWebPermission('users');
    }

    /**
     * เปลี่ยนสถานะระงับ/เปิดใช้งานของผู้ใช้เป้าหมายได้หรือไม่
     */
    public function canChangeAccountStatusForUser(User $target): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isSameUser($target)) {
            return false;
        }

        return $this->canWebManageWebUser($target);
    }

    /**
     * กำหนดสายงานให้ผู้ใช้เป้าหมายได้หรือไม่
     */
    public function canChangeWorkRoutesForUser(User $target): bool
    {
        return $this->canAssignDepartmentsToUser($target);
    }

    /**
     * เปิด/ปิดโหมดฝึกอบรมมือถือให้ผู้ใช้เป้าหมายได้หรือไม่
     */
    public function canChangeMobileTrainingModeForUser(User $target): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isSameUser($target)) {
            return false;
        }

        return $this->canWebManageWebUser($target);
    }

    /**
     * เปลี่ยนรหัสพนักงาน (QR) ของผู้ใช้เป้าหมายได้หรือไม่
     */
    public function canChangeUserCodeForUser(User $target): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isSameUser($target)) {
            return false;
        }

        return $this->canWebManageWebUser($target);
    }

    /**
     * เลือกแผนก/ตำแหน่งนี้ในฟอร์มพนักงานได้หรือไม่
     */
    public function canSelectDepartmentForUser(Department $department): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $blockedIds = config('user_departments.assign_blocked_department_ids', ['ADM']);
        if (in_array((string) $department->dep_id, $blockedIds, true)) {
            return false;
        }

        $note = (string) ($department->note ?? '');
        if ($note !== '' && str_contains($note, 'ไม่ให้ผู้ใช้เลือก')) {
            return false;
        }

        return true;
    }

    /**
     * สิทธิ์หน้าเว็บจาก web_permissions ของบทบาทที่ active
     */
    public function hasWebPermission(string $key): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $roles = $this->cachedActiveRoles();
        if ($roles->isEmpty()) {
            return true;
        }

        foreach ($roles as $role) {
            $wp = $role->web_permissions ?? [];
            if (! empty($wp[$key])) {
                return true;
            }
        }

        return false;
    }

    /**
     * เข้าเว็บ (session) ได้หรือไม่ — อิงบทบาทที่ active; ไม่มีบทบาท = อนุญาต (พฤติกรรมเดิม)
     */
    public function canLoginWeb(): bool
    {
        if ((int) $this->inactive === 1) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $roles = $this->cachedActiveRoles();
        if ($roles->isEmpty()) {
            return true;
        }

        foreach ($roles as $role) {
            if ((bool) ($role->allow_web_login ?? true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * เข้าแอปมือถือ (API token) ได้หรือไม่
     */
    public function canLoginMobile(): bool
    {
        if ((int) $this->inactive === 1) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $roles = $this->cachedActiveRoles();
        if ($roles->isEmpty()) {
            return true;
        }

        foreach ($roles as $role) {
            if ((bool) ($role->allow_mobile_login ?? true)) {
                return true;
            }
        }

        return false;
    }

    public function resolvedMobileLoginMode(): string
    {
        return MobileLoginMode::normalize($this->mobile_login_mode ?? MobileLoginMode::BOTH);
    }

    public function allowsMobileImeiLogin(): bool
    {
        return MobileLoginMode::allowsImei($this->resolvedMobileLoginMode());
    }

    public function allowsMobilePasswordLogin(): bool
    {
        return MobileLoginMode::allowsPassword($this->resolvedMobileLoginMode());
    }

    public function maskedMobileDeviceId(): ?string
    {
        return MobileDeviceId::mask($this->mobile_device_id);
    }

    public function canManageRoles(): bool
    {
        return $this->hasWebPermission('roles');
    }

    /**
     * URL หลังล็อกอินเมื่อไม่มี intended — เลือกเมนูแรกที่มีสิทธิ์
     */
    public function defaultWebHome(): string
    {
        if ($this->hasWebPermission('dashboard')) {
            return route('dashboard');
        }
        $checks = [
            'transactions' => fn () => route('transactions.index'),
            'reports' => fn () => route('reports.index'),
            'users' => fn () => route('users.index'),
            'roles' => fn () => route('roles.index'),
            'suppliers' => fn () => route('suppliers.index'),
            'hospitals' => fn () => route('hospitals.index'),
            'factories' => fn () => route('factories.index'),
            'waste_types' => fn () => route('waste-types.index'),
            'parent_zones' => fn () => route('parent-zones.regions.index'),
            'cars' => fn () => route('vehicles.index'),
            'tanks' => fn () => route('tanks.index'),
            'printers' => fn () => route('printers.index'),
            'scales' => fn () => route('scales.index'),
            'inverters' => fn () => route('inverters.index'),
            'settings' => fn () => route('settings.index'),
            'system_health' => fn () => route('system-health.index'),
            'feedback' => fn () => route('feedback.mine'),
            'feedback_tickets' => fn () => route('feedback.admin.index'),
        ];
        foreach ($checks as $perm => $resolver) {
            if ($this->hasWebPermission($perm)) {
                return $resolver();
            }
        }

        return route('users.show', $this);
    }

    /**
     * จัดการคำขอ feedback (รายการแอดมิน / แก้สถานะ / แนบไฟล์ / ลบไฟล์แนบของผู้อื่น)
     */
    public function canManageFeedbackTickets(): bool
    {
        return $this->hasWebPermission('feedback_tickets');
    }

    /**
     * ลบคำขอ feedback ทั้งเคส (สิทธิ์ feedback_tickets_delete หรือแอดมินระบบ)
     */
    public function canDeleteFeedbackTickets(): bool
    {
        if (! $this->canManageFeedbackTickets()) {
            return false;
        }

        if ($this->hasWebPermission('feedback_tickets_delete')) {
            return true;
        }

        if ($this->isAdmin()) {
            return true;
        }

        // ไม่มีบทบาท active = สิทธิ์เต็มเหมือน hasWebPermission (พฤติกรรมเดิมของระบบ)
        if ($this->cachedActiveRoles()->isEmpty()) {
            return true;
        }

        $adminLevel = (int) config('role_hierarchy.levels.Admin', 100000);

        return $this->webRoleHierarchyLevel() >= $adminLevel;
    }

    /**
     * มีสิทธิ์อย่างน้อยหนึ่งคีย์ (OR) — ใช้จับคู่เมนูที่รองรับสิทธิ์เก่า settings
     *
     * @param  list<string>  $keys
     */
    public function hasAnyWebPermission(array $keys): bool
    {
        foreach ($keys as $key) {
            if ($this->hasWebPermission($key)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the user's status text
     */
    public function getStatusTextAttribute()
    {
        return ((int) $this->attributeIfLoaded('inactive', 0)) === 0 ? 'ใช้งาน' : 'ระงับ';
    }

    /**
     * Get the user's status color
     */
    public function getStatusColorAttribute()
    {
        return ((int) $this->attributeIfLoaded('inactive', 0)) === 0 ? 'green' : 'red';
    }

    /**
     * Get the user's display name
     */
    public function getDisplayNameAttribute()
    {
        $fullName = trim((string) $this->attributeIfLoaded('full_name', ''));
        if ($fullName !== '') {
            return $fullName;
        }

        $userCode = trim((string) $this->attributeIfLoaded('user_code', ''));
        if ($userCode !== '') {
            return $userCode;
        }

        return (string) $this->attributeIfLoaded('uname', '');
    }

    /**
     * ค้นหาผู้ใช้ที่เปิดใช้งานสำหรับล็อกอิน — รหัสพนักงาน, อีเมล หรือ uname เดิม (รองรับข้อมูลเก่า)
     */
    public static function findActiveByLoginIdentifier(string $identifier): ?self
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }

        $loginKey = UserIdentifierNormalizer::loginKey($identifier);

        return static::query()
            ->where('inactive', 0)
            ->where(function ($query) use ($identifier, $loginKey) {
                $query->where('email', $identifier);
                if ($loginKey !== null) {
                    $query->orWhere('user_code', $loginKey)
                        ->orWhere('uname', $loginKey);
                }
            })
            ->first();
    }

    /**
     * URL รูปพนักงานสำหรับเว็บ (storage/public) — ไม่มีรูปคืน null ให้ UI ใช้ avatar สีน้ำเงิน
     */
    public function webAvatarUrl(): ?string
    {
        $meta = $this->avatarStorageMeta();

        return $meta !== null ? $meta['web_url'] : null;
    }

    /**
     * Avatar metadata for mobile login profile.
     *
     * @return array{storage_path: string, web_url: string, mobile_url: string, mobile_auth: bool}|null
     */
    public function avatarStorageMeta(): ?array
    {
        $img = $this->attributeIfLoaded('user_img');
        if (! is_string($img) || trim($img) === '') {
            return null;
        }
        $img = trim($img);
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('public');

        if (str_starts_with($img, 'user_avatars/'.$this->id.'/') && $disk->exists($img)) {
            return [
                'storage_path' => $img,
                'web_url' => route('users.avatar.show', $this, absolute: false),
                'mobile_url' => url('/api/auth/avatar-image'),
                'mobile_auth' => true,
            ];
        }

        $legacy = 'img'.$this->id.'/'.ltrim($img, '/');
        if ($disk->exists($legacy)) {
            return [
                'storage_path' => $legacy,
                'web_url' => asset('storage/'.$legacy),
                'mobile_url' => asset('storage/'.$legacy),
                'mobile_auth' => false,
            ];
        }

        return null;
    }

    /**
     * Scope for active users
     */
    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    /**
     * Scope for inactive users
     */
    public function scopeInactive($query)
    {
        return $query->where('inactive', 1);
    }
}
