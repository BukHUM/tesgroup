<?php

namespace App\Support;

use App\Models\MyUser;
use App\Services\Mobile\MobileAuthService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * นับและรายงานผู้ใช้ออนไลน์จาก session ฐานข้อมูล (เว็บ) และ Sanctum tokens (แอปมือถือ)
 */
class OnlineUserStats
{
    /** ชื่อ token ที่แอปมือถือสร้างตอนล็อกอิน (ต้องตรงกับ Api\AuthController) */
    public const MOBILE_TOKEN_NAME = 'Personal Access Token (TES.GROUP)';

    /**
     * ถือว่า "ออนไลน์" ถ้ามีกิจกรรมภายในช่วงนี้ (นาที)
     */
    public static function idleMinutes(): int
    {
        $m = (int) env('ONLINE_USERS_IDLE_MINUTES', 10);

        return max(1, min(120, $m));
    }

    /**
     * @return array{web_users: int, mobile_users: int, total_users: int, time_th: string, generated_at: string, idle_minutes: int}
     */
    public static function snapshot(): array
    {
        $cutoff = now()->subMinutes(self::idleMinutes());
        $web = self::countWebUsers($cutoff);
        $mobile = self::countMobileUsers($cutoff);

        return [
            'web_users' => $web,
            'mobile_users' => $mobile,
            'total_users' => $web + $mobile,
            'time_th' => now()->format('H:i:s'),
            'generated_at' => now()->toIso8601String(),
            'idle_minutes' => self::idleMinutes(),
        ];
    }

    /**
     * รายละเอียดเซสชันเว็บ + โทเคนมือถือสำหรับหน้ารายงาน
     *
     * @return array{
     *     web_sessions: Collection<int, array<string, mixed>>,
     *     mobile_tokens: Collection<int, array<string, mixed>>,
     *     idle_minutes: int,
     *     generated_at: Carbon
     * }
     */
    public static function detail(): array
    {
        $cutoff = now()->subMinutes(self::idleMinutes());

        return [
            'web_sessions' => self::collectWebSessions($cutoff),
            'mobile_tokens' => self::collectMobileTokens($cutoff),
            'idle_minutes' => self::idleMinutes(),
            'generated_at' => now(),
        ];
    }

    protected static function countWebUsers(\DateTimeInterface $cutoff): int
    {
        if (! self::webSessionsAvailable()) {
            return 0;
        }

        return (int) (self::webSessionsBase($cutoff)
            ->selectRaw('COUNT(DISTINCT s.user_id) as c')
            ->value('c') ?? 0);
    }

    protected static function countMobileUsers(\DateTimeInterface $cutoff): int
    {
        if (! SchemaCache::hasTable('personal_access_tokens')) {
            return 0;
        }

        return (int) (self::mobileTokensBase($cutoff)
            ->selectRaw('COUNT(DISTINCT t.tokenable_id) as c')
            ->value('c') ?? 0);
    }

    protected static function collectWebSessions(\DateTimeInterface $cutoff): Collection
    {
        if (! self::webSessionsAvailable()) {
            return collect();
        }

        return self::webSessionsBase($cutoff)
            ->orderByDesc('s.last_activity')
            ->select([
                's.id as session_key',
                's.user_id',
                'u.uname',
                'u.full_name',
                'u.email',
                's.ip_address',
                's.user_agent',
                's.last_activity',
            ])
            ->get()
            ->map(function ($row) {
                $last = self::unixToAppTime((int) $row->last_activity);

                return [
                    'session_key' => $row->session_key,
                    'user_id' => (int) $row->user_id,
                    'display_name' => $row->full_name ?: $row->uname,
                    'uname' => $row->uname,
                    'email' => $row->email,
                    'ip_address' => $row->ip_address,
                    'user_agent' => $row->user_agent,
                    'user_agent_short' => self::shortUserAgent($row->user_agent),
                    'last_activity_at' => $last,
                    'channel' => 'web',
                    'channel_label' => 'เว็บไซต์',
                ];
            });
    }

    protected static function collectMobileTokens(\DateTimeInterface $cutoff): Collection
    {
        if (! SchemaCache::hasTable('personal_access_tokens')) {
            return collect();
        }

        $hasLoginMeta = SchemaCache::hasColumn('personal_access_tokens', 'login_method');
        $hasDeviceMeta = SchemaCache::hasColumn('personal_access_tokens', 'os_version');
        $select = [
            't.id as token_id',
            't.tokenable_id as user_id',
            'u.uname',
            'u.full_name',
            'u.email',
            't.last_used_at',
            't.updated_at',
            't.created_at',
        ];
        if ($hasLoginMeta) {
            $select = array_merge($select, [
                't.login_method',
                't.login_latitude',
                't.login_longitude',
                't.login_location_at',
            ]);
        }
        if ($hasDeviceMeta) {
            $select = array_merge($select, [
                't.device_platform',
                't.os_version',
                't.os_sdk',
                't.device_model',
                't.app_version',
            ]);
        }

        $tokens = self::mobileTokensBase($cutoff)
            ->orderByRaw('COALESCE(t.last_used_at, t.updated_at) DESC')
            ->select($select)
            ->get();

        $userIds = $tokens->pluck('user_id')->unique()->map(fn ($id) => (int) $id)->values()->all();
        $geoByUser = self::latestEmpCheckinLocationsForUserIds($userIds);

        return $tokens->map(function ($row) use ($geoByUser, $hasLoginMeta, $hasDeviceMeta) {
            $lastUsed = $row->last_used_at ? self::parseDbTime($row->last_used_at) : null;
            $updated = $row->updated_at ? self::parseDbTime($row->updated_at) : null;
            $created = $row->created_at ? self::parseDbTime($row->created_at) : null;
            $candidates = array_values(array_filter([$lastUsed, $updated, $created], fn ($d) => $d !== null));
            $lastActive = ! empty($candidates)
                ? collect($candidates)->sortByDesc(fn (Carbon $d) => $d->timestamp)->first()
                : null;

            $uid = (int) $row->user_id;
            $checkinGeo = $geoByUser[$uid] ?? null;
            $loginMethod = $hasLoginMeta ? ($row->login_method ?? null) : null;
            $loginLat = $hasLoginMeta ? self::toFloatCoord($row->login_latitude ?? null) : null;
            $loginLng = $hasLoginMeta ? self::toFloatCoord($row->login_longitude ?? null) : null;
            $loginGeoAt = ($hasLoginMeta && ! empty($row->login_location_at))
                ? self::parseDbTime($row->login_location_at)
                : null;

            $latestLat = null;
            $latestLng = null;
            $latestGeoAt = null;
            $latestGeoLabel = null;
            $latestGeoSource = null;

            if (self::isValidLatLng($loginLat, $loginLng)) {
                $latestLat = $loginLat;
                $latestLng = $loginLng;
                $latestGeoAt = $loginGeoAt;
                $latestGeoLabel = 'พิกัดตอนเข้าสู่ระบบ';
                $latestGeoSource = 'login';
            } elseif ($checkinGeo !== null) {
                $latestLat = $checkinGeo['lat'];
                $latestLng = $checkinGeo['lng'];
                $latestGeoAt = $checkinGeo['recorded_at'];
                $latestGeoLabel = $checkinGeo['label'];
                $latestGeoSource = 'checkin';
            }

            return [
                'token_id' => (int) $row->token_id,
                'user_id' => $uid,
                'display_name' => $row->full_name ?: $row->uname,
                'uname' => $row->uname,
                'email' => $row->email,
                'last_used_at' => $lastUsed,
                'updated_at' => $updated,
                'created_at' => $created,
                'last_active_at' => $lastActive,
                'channel' => 'mobile',
                'channel_label' => 'แอปมือถือ (API)',
                'login_method' => $loginMethod,
                'login_method_label' => MobileAuthService::loginMethodLabel($loginMethod),
                'device_platform' => $hasDeviceMeta ? ($row->device_platform ?? null) : null,
                'os_version' => $hasDeviceMeta ? ($row->os_version ?? null) : null,
                'os_sdk' => $hasDeviceMeta && $row->os_sdk !== null ? (int) $row->os_sdk : null,
                'device_model' => $hasDeviceMeta ? ($row->device_model ?? null) : null,
                'app_version' => $hasDeviceMeta
                    ? MobileTokenDeviceMeta::normalizeAppVersion($row->app_version ?? null)
                    : null,
                'os_label' => MobileTokenDeviceMeta::displayLabel(
                    $hasDeviceMeta ? ($row->device_platform ?? null) : null,
                    $hasDeviceMeta ? ($row->os_version ?? null) : null,
                    $hasDeviceMeta && $row->os_sdk !== null ? (int) $row->os_sdk : null,
                ),
                'location_note' => 'พิกัดตอนเข้าสู่ระบบหรือจากการเช็คอิน QR ล่าสุด — คลิกพิกัดเพื่อเปิด Google Maps',
                'latest_lat' => $latestLat,
                'latest_lng' => $latestLng,
                'latest_geo_label' => $latestGeoLabel,
                'latest_geo_at' => $latestGeoAt,
                'latest_geo_source' => $latestGeoSource,
                'maps_url' => ($latestLat !== null && $latestLng !== null)
                    ? self::googleMapsUrl($latestLat, $latestLng)
                    : null,
            ];
        });
    }

    /**
     * พิกัดล่าสุดต่อ user จาก tb_checkin ประเภทพนักงาน (emp) — ตรงกับแอปเช็คอิน QR
     *
     * @param  list<int>  $userIds
     * @return array<int, array{lat: float, lng: float, label: ?string, recorded_at: Carbon, maps_url: string}>
     */
    protected static function latestEmpCheckinLocationsForUserIds(array $userIds): array
    {
        if ($userIds === [] || ! SchemaCache::hasTable('tb_checkin')) {
            return [];
        }

        $tcol = SchemaCache::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $tcol)) {
            $tcol = 'checkin_time';
        }

        $sub = DB::table('tb_checkin')
            ->select('user_id', DB::raw('MAX(`'.$tcol.'`) as latest_at'))
            ->where('inactive', 0)
            ->whereIn('user_id', $userIds)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when(SchemaCache::hasColumn('tb_checkin', 'checkin_type'), fn ($q) => $q->where('checkin_type', 'emp'))
            ->groupBy('user_id');

        $labelSql = self::checkinGeoLabelSql('c');

        $rows = DB::table('tb_checkin as c')
            ->joinSub($sub, 'm', function ($join) {
                $join->on('c.user_id', '=', 'm.user_id');
            })
            ->whereRaw('c.`'.$tcol.'` = m.latest_at')
            ->where('c.inactive', 0)
            ->whereIn('c.user_id', $userIds)
            ->whereNotNull('c.latitude')
            ->whereNotNull('c.longitude')
            ->when(SchemaCache::hasColumn('tb_checkin', 'checkin_type'), fn ($q) => $q->where('c.checkin_type', 'emp'))
            ->select([
                'c.user_id',
                'c.latitude',
                'c.longitude',
                DB::raw($labelSql.' as geo_label'),
                DB::raw('c.`'.$tcol.'` as recorded_at'),
            ])
            ->orderByDesc('c.id')
            ->get()
            ->unique('user_id');

        $out = [];
        foreach ($rows as $r) {
            $lat = self::toFloatCoord($r->latitude ?? null);
            $lng = self::toFloatCoord($r->longitude ?? null);
            if (! self::isValidLatLng($lat, $lng)) {
                continue;
            }
            $uid = (int) $r->user_id;
            $recorded = self::parseDbTime($r->recorded_at);
            $label = isset($r->geo_label) && $r->geo_label !== '' ? (string) $r->geo_label : null;
            $out[$uid] = [
                'lat' => $lat,
                'lng' => $lng,
                'label' => $label,
                'recorded_at' => $recorded,
                'maps_url' => self::googleMapsUrl($lat, $lng),
            ];
        }

        return $out;
    }

    protected static function toFloatCoord(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (! is_numeric($value)) {
            return null;
        }

        return (float) $value;
    }

    protected static function isValidLatLng(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return false;
        }

        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180;
    }

    public static function googleMapsUrl(float $lat, float $lng): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($lat.','.$lng);
    }

    public static function webSessionsAvailable(): bool
    {
        return config('session.driver') === 'database' && SchemaCache::hasTable('sessions');
    }

    protected static function webSessionsBase(\DateTimeInterface $cutoff)
    {
        $ts = $cutoff->getTimestamp();

        return DB::table('sessions as s')
            ->join('tb_user as u', 'u.id', '=', 's.user_id')
            ->whereNotNull('s.user_id')
            ->where('s.last_activity', '>=', $ts)
            ->where('u.inactive', 0);
    }

    protected static function mobileTokensBase(\DateTimeInterface $cutoff)
    {
        return DB::table('personal_access_tokens as t')
            ->join('tb_user as u', 'u.id', '=', 't.tokenable_id')
            ->where('t.tokenable_type', MyUser::class)
            ->where('t.name', self::MOBILE_TOKEN_NAME)
            ->where('u.inactive', 0)
            ->where(function ($q) use ($cutoff) {
                $q->where('t.last_used_at', '>=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff) {
                        $q2->whereNull('t.last_used_at')
                            ->where('t.updated_at', '>=', $cutoff);
                    });
            })
            ->where(function ($q) {
                $q->whereNull('t.expires_at')
                    ->orWhere('t.expires_at', '>', now());
            });
    }

    protected static function checkinGeoLabelSql(string $alias = 'c'): string
    {
        $hasChk = SchemaCache::hasColumn('tb_checkin', 'chk_address');
        $hasLoc = SchemaCache::hasColumn('tb_checkin', 'location');
        $p = $alias.'.';

        if ($hasChk && $hasLoc) {
            return "NULLIF(TRIM(COALESCE({$p}chk_address, {$p}location, '')), '')";
        }
        if ($hasChk) {
            return "NULLIF(TRIM({$p}chk_address), '')";
        }
        if ($hasLoc) {
            return "NULLIF(TRIM({$p}location), '')";
        }

        return "''";
    }

    protected static function appTimezone(): string
    {
        return (string) config('app.timezone', 'Asia/Bangkok');
    }

    protected static function unixToAppTime(int $timestamp): Carbon
    {
        return Carbon::createFromTimestamp($timestamp, self::appTimezone());
    }

    protected static function parseDbTime(mixed $value): Carbon
    {
        return Carbon::parse($value, self::appTimezone());
    }

    protected static function shortUserAgent(?string $ua): string
    {
        if ($ua === null || $ua === '') {
            return '—';
        }

        $oneLine = preg_replace('/\s+/', ' ', $ua) ?? $ua;

        return Str::limit($oneLine, 120);
    }
}
