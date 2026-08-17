<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\MyUser;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\MobileDeviceId;
use App\Support\MobileDeviceLastSeen;
use App\Support\MobileLoginMode;
use App\Support\MobileTokenDeviceMeta;
use App\Support\OnlineUserStats;
use App\Support\UserIdentifierNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class MobileAuthService
{
    public function __construct(
        private readonly MobileRemoteConfigService $mobileConfig,
    ) {}

    /**
     * @return array{fnsuccess: bool, message: string, userModel: ?MyUser, gateUser: ?User}
     */
    public function authenticatePassword(string $uname, string $password): array
    {
        $loginKey = UserIdentifierNormalizer::loginKey($uname);
        $userModel = null;
        $gateUser = null;
        $message = '';

        try {
            if ($loginKey === null) {
                $message = 'User not found';
            } else {
                $userModel = MyUser::query()
                    ->where(function ($query) use ($loginKey) {
                        $query->where('user_code', $loginKey)
                            ->orWhere('uname', $loginKey);
                    })
                    ->first();
            }

            if (! $userModel) {
                $message = 'User not found: '.$uname;
            } elseif ((int) $userModel->inactive === 1) {
                $message = 'User account is inactive';
            } elseif (! Hash::check($password, $userModel->password)) {
                $message = 'Invalid password for user: '.$uname;
            } elseif (! MobileLoginMode::allowsPassword($userModel->mobile_login_mode ?? MobileLoginMode::BOTH)) {
                $message = 'บัญชีนี้ต้องเข้าสู่ระบบด้วยเครื่องที่ลงทะเบียนเท่านั้น';
            } else {
                $gateResult = $this->gateMobileUser($userModel);
                if (! $gateResult['ok']) {
                    $message = $gateResult['message'];
                } else {
                    $gateUser = $gateResult['gateUser'];
                }
            }
        } catch (\Throwable $e) {
            $message = 'Login error: '.$e->getMessage();
        }

        return [
            'fnsuccess' => $message === '' && $userModel !== null && $gateUser !== null,
            'message' => $message,
            'userModel' => $message === '' ? $userModel : null,
            'gateUser' => $gateUser,
        ];
    }

    /**
     * @return array{fnsuccess: bool, message: string, userModel: ?MyUser, gateUser: ?User}
     */
    public function authenticateImei(string $deviceId, ?string $devicePlatform = null): array
    {
        $userModel = null;
        $gateUser = null;
        $message = '';

        $normalized = MobileDeviceId::normalize($deviceId);
        if ($normalized === null) {
            return [
                'fnsuccess' => false,
                'message' => 'ไม่พบรหัสเครื่อง กรุณาติดต่อผู้ดูแลระบบ',
                'userModel' => null,
                'gateUser' => null,
            ];
        }

        try {
            $userModel = MyUser::query()
                ->where('mobile_device_id', $normalized)
                ->first();

            if (! $userModel) {
                $message = 'เครื่องนี้ยังไม่ได้ลงทะเบียน กรุณาติดต่อผู้ดูแลระบบ';
            } elseif ((int) $userModel->inactive === 1) {
                $message = 'User account is inactive';
            } elseif (! MobileLoginMode::allowsImei($userModel->mobile_login_mode ?? MobileLoginMode::BOTH)) {
                $message = 'บัญชีนี้ต้องเข้าสู่ระบบด้วยชื่อผู้ใช้และรหัสผ่าน';
            } elseif (trim((string) $userModel->mobile_device_id) === '') {
                $message = 'เครื่องนี้ยังไม่ได้ลงทะเบียน กรุณาติดต่อผู้ดูแลระบบ';
            } else {
                $gateResult = $this->gateMobileUser($userModel);
                if (! $gateResult['ok']) {
                    $message = $gateResult['message'];
                } else {
                    $gateUser = $gateResult['gateUser'];
                }
            }
        } catch (\Throwable $e) {
            $message = 'Login error: '.$e->getMessage();
        }

        return [
            'fnsuccess' => $message === '' && $userModel !== null && $gateUser !== null,
            'message' => $message,
            'userModel' => $message === '' ? $userModel : null,
            'gateUser' => $gateUser,
        ];
    }

    /**
     * @param  array{device_platform?: ?string, os_version?: ?string, os_sdk?: ?int, device_model?: ?string, app_version?: ?string}|null  $deviceMeta
     * @return array{fnsuccess: bool|string, message: string, user: array|object, work_route_ids: array, tes_token: string, original_token: string, secret: string, allpos: array, qr: array, master_data_deferred: bool, appver: string}
     */
    public function buildLoginPayload(
        MyUser $userModel,
        User $gateUser,
        string $loginMethod = 'password',
        ?float $latitude = null,
        ?float $longitude = null,
        ?array $deviceMeta = null,
    ): array {
        $mergedMeta = MobileDeviceLastSeen::merge(
            $this->existingMobileDeviceMeta($userModel),
            is_array($deviceMeta) ? $deviceMeta : [],
        );

        $userModel->tokens()
            ->where('name', OnlineUserStats::MOBILE_TOKEN_NAME)
            ->delete();

        $tokenResult = $userModel->createToken(OnlineUserStats::MOBILE_TOKEN_NAME);
        $token = $tokenResult->plainTextToken;
        $this->storeLoginMetaOnToken(
            $tokenResult->accessToken,
            $loginMethod,
            $latitude,
            $longitude,
            $mergedMeta,
        );
        MobileDeviceLastSeen::remember((int) $userModel->id, $mergedMeta);

        $workRouteIds = $gateUser->workRouteIds();
        $userRows = $this->mobileLoginProfileRows((int) $userModel->id, $gateUser);

        [$newToken, $encode] = $this->obfuscateToken($token);

        Log::info('mobile_login', [
            'method' => $loginMethod,
            'user_id' => $userModel->id,
            'uname' => $userModel->uname,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);

        return [
            'fnsuccess' => true,
            'message' => '',
            'user' => $userRows,
            'work_route_ids' => $workRouteIds,
            'tes_token' => $newToken,
            'original_token' => $token,
            'secret' => $encode,
            'allpos' => [],
            'qr' => [],
            'master_data_deferred' => true,
            'appver' => $this->getAppVersion(),
        ];
    }

    /**
     * @return array{0: ?float, 1: ?float}
     */
    public static function parseLoginCoordinates(mixed $latitude, mixed $longitude): array
    {
        if ($latitude === null || $longitude === '' || $longitude === null || $latitude === '') {
            return [null, null];
        }
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return [null, null];
        }

        $lat = (float) $latitude;
        $lng = (float) $longitude;
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return [null, null];
        }

        return [$lat, $lng];
    }

    public static function loginMethodLabel(?string $method): string
    {
        return match ($method) {
            'imei' => 'IMEI',
            'password' => 'รหัสพนักงาน',
            default => '—',
        };
    }

    /**
     * Persist brand/model/device id from the current request onto the Sanctum
     * token and last-seen snapshot — used by password login restore (getUserLogin).
     */
    public function rememberDeviceFromRequest(Request $request): void
    {
        $user = $request->user();
        if ($user === null) {
            return;
        }

        $meta = MobileTokenDeviceMeta::fromLoginInput($request->all());
        $token = $user->currentAccessToken();
        MobileTokenDeviceMeta::applyToToken($token, $meta);
        MobileDeviceLastSeen::remember((int) $user->id, $meta);
    }

    /**
     * @param  array{device_platform?: ?string, os_version?: ?string, os_sdk?: ?int, device_model?: ?string, app_version?: ?string}|null  $deviceMeta
     */
    private function storeLoginMetaOnToken(
        mixed $tokenRecord,
        string $loginMethod,
        ?float $latitude,
        ?float $longitude,
        ?array $deviceMeta = null,
    ): void {
        if ($tokenRecord === null) {
            return;
        }

        if (SchemaCache::hasColumn('personal_access_tokens', 'login_method')) {
            $hasCoords = $latitude !== null && $longitude !== null;
            $tokenRecord->forceFill([
                'login_method' => $loginMethod === 'imei' ? 'imei' : 'password',
                'login_latitude' => $latitude,
                'login_longitude' => $longitude,
                'login_location_at' => $hasCoords ? now() : null,
            ])->save();
        }

        if (is_array($deviceMeta)) {
            MobileTokenDeviceMeta::applyToToken($tokenRecord, $deviceMeta);
        }
    }

    /**
     * @return array{device_id: ?string, device_brand: ?string, device_model: ?string, device_platform: ?string, os_version: ?string, os_sdk: ?int, app_version: ?string}
     */
    private function existingMobileDeviceMeta(MyUser $userModel): array
    {
        $seen = MobileDeviceLastSeen::forUserIds([(int) $userModel->id]);
        $fromSeen = $seen[(int) $userModel->id] ?? [];

        $token = $userModel->tokens()
            ->where('name', OnlineUserStats::MOBILE_TOKEN_NAME)
            ->orderByDesc('id')
            ->first();

        $fromToken = [];
        if ($token !== null) {
            $fromToken = [
                'device_id' => SchemaCache::hasColumn('personal_access_tokens', 'device_id') ? ($token->device_id ?? null) : null,
                'device_brand' => SchemaCache::hasColumn('personal_access_tokens', 'device_brand') ? ($token->device_brand ?? null) : null,
                'device_model' => SchemaCache::hasColumn('personal_access_tokens', 'device_model') ? ($token->device_model ?? null) : null,
                'device_platform' => SchemaCache::hasColumn('personal_access_tokens', 'device_platform') ? ($token->device_platform ?? null) : null,
                'os_version' => SchemaCache::hasColumn('personal_access_tokens', 'os_version') ? ($token->os_version ?? null) : null,
                'os_sdk' => SchemaCache::hasColumn('personal_access_tokens', 'os_sdk') ? ($token->os_sdk ?? null) : null,
                'app_version' => SchemaCache::hasColumn('personal_access_tokens', 'app_version') ? ($token->app_version ?? null) : null,
            ];
        }

        return MobileDeviceLastSeen::merge($fromSeen, $fromToken);
    }

    /**
     * @return array{ok: bool, message: string, gateUser: ?User}
     */
    private function gateMobileUser(MyUser $userModel): array
    {
        if ($this->mobileConfig->isMaintenanceMode()) {
            return [
                'ok' => false,
                'message' => $this->mobileConfig->maintenanceMessage(),
                'gateUser' => null,
            ];
        }

        $gateUser = User::query()->with(['workRoutes', 'roles'])->find($userModel->id);
        if (! $gateUser || ! $gateUser->canLoginMobile()) {
            return [
                'ok' => false,
                'message' => 'บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านแอปมือถือตามบทบาทที่กำหนด',
                'gateUser' => null,
            ];
        }

        return ['ok' => true, 'message' => '', 'gateUser' => $gateUser];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function obfuscateToken(string $token): array
    {
        if ($token === '') {
            return ['', ''];
        }

        $secret_start1 = rand(65, 99);
        $secret_start2 = rand(15, 30);
        $secret_start3 = rand(10, 20);
        $randomString1 = $this->randomString($secret_start2);
        $randomString2 = $this->randomString($secret_start2);
        $randomString3 = $this->randomString($secret_start3);
        $token1 = substr($token, 0, $secret_start1);
        $token2 = substr($token, $secret_start1, $secret_start2);
        $token3 = substr($token, $secret_start1 + $secret_start2, strlen($token) - ($secret_start1 + $secret_start2));
        $newToken = $token1.''.$randomString1.''.$token3;
        $encode = $randomString2.''.$token2.''.$randomString3.''.(($secret_start1) - 10).'0'.(($secret_start1 + $secret_start2) * 2);

        return [$newToken, $encode];
    }

    /**
     * @return array<int, object>
     */
    public function mobileLoginProfileRows(int $userId, User $gateUser): array
    {
        $rows = DB::select("
                SELECT
                    a.id,
                    a.uname,
                    a.full_name,
                    a.user_code,
                    a.user_level,
                    a.user_img as user_img,
                    b.inactive as permission,
                    b.dep_name as position_name
                FROM tb_user a
                LEFT JOIN tb_department b ON a.user_level = b.dep_id AND b.inactive IN (0,99)
                WHERE a.id = ? AND a.inactive = 0",
            [$userId]);

        return $this->attachMobileProfileFields($rows, $gateUser);
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<int, object>
     */
    private function attachMobileProfileFields(array $rows, User $gateUser): array
    {
        $super = $gateUser->bypassesMobileEmployeeScope();
        $gateUser->loadMissing(['workRoutes', 'department', 'departments']);

        $deptNames = $gateUser->departments
            ->pluck('dep_name')
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique()
            ->values();
        if ($deptNames->isEmpty() && $gateUser->department !== null) {
            $main = trim((string) $gateUser->department->dep_name);
            if ($main !== '') {
                $deptNames = collect([$main]);
            }
        }
        $positionName = $deptNames->implode(', ');

        $workRouteList = $gateUser->workRoutes
            ->map(fn ($z) => $z->routeHospitalDisplayLabel())
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '' && $s !== '—')
            ->unique()
            ->values();
        $workRouteLabels = $workRouteList->implode(', ');

        $gate = app(MobileCheckinGateService::class)->evaluateForUser((int) $gateUser->id);
        $gateService = app(MobileCheckinGateService::class);
        $factoryOpsPolicy = app(MobileFactoryOpsUserPolicy::class);
        $requiresTripGate = $gateService->requiresTripCheckinGate($gateUser);
        if ($factoryOpsPolicy->shouldExemptFromEmployeeCheckinGate($gateUser)) {
            $gate['needs_checkin'] = false;
        }

        foreach ($rows as $row) {
            $row->needs_checkin_gate = $gate['needs_checkin'] ? 1 : 0;
            $row->checkin_diff_hh = $gate['checkin_diff_hh'];
            $row->last_emp_checkin_at = $gate['last_emp_checkin_at'];
            $row->last_emp_checkin_date = $gate['last_emp_checkin_date'];
            $row->checkin_stale_hours = $gateService->staleHours();
            $row->checkin_gate_mode = $gateService->mode();
            $row->requires_trip_checkin_gate = $requiresTripGate ? 1 : 0;
            $row->is_factory_ops_user = $factoryOpsPolicy->isFactoryOpsUser($gateUser) ? 1 : 0;
            $row->mobile_super_user = $super ? 1 : 0;
            $full = trim((string) ($row->full_name ?? ''));
            $parts = $full !== '' ? preg_split('/\s+/u', $full, 2) : [];
            $row->first_name = is_array($parts) && isset($parts[0]) ? trim((string) $parts[0]) : '';
            $row->last_name = is_array($parts) && isset($parts[1]) ? trim((string) $parts[1]) : '';
            if ($positionName !== '') {
                $row->position_name = $positionName;
            }
            $row->work_route_labels = $workRouteLabels;
            $row->work_route_list = $workRouteList->all();
            $avatar = $gateUser->avatarStorageMeta();
            $row->avatar_url = null;
            $row->avatar_auth = 0;
            $row->avatar_cache_bust = null;
            if ($avatar !== null && ! empty($avatar['storage_path'])) {
                $disk = Storage::disk('public');
                if ($disk->exists($avatar['storage_path'])) {
                    $row->avatar_cache_bust = $disk->lastModified($avatar['storage_path']);
                    $row->avatar_url = URL::temporarySignedRoute(
                        'api.user.avatar',
                        now()->addHours(48),
                        ['user' => $gateUser->id],
                        absolute: true,
                    );
                }
            }
            $row->mobile_training_mode = $gateUser->mobile_training_mode ? 1 : 0;
        }

        return $rows;
    }

    public function getAppVersion(): string
    {
        $data = DB::select('select * from tb_appversion');
        if (empty($data)) {
            return '1.0.0';
        }

        return (string) $data[0]->version_id;
    }

    private function randomString(int $length): string
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }

        return $randomString;
    }
}
