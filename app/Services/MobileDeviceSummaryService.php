<?php

namespace App\Services;

use App\Models\MyUser;
use App\Models\User;
use App\Support\DeviceBrand;
use App\Support\MobileDeviceLastSeen;
use App\Support\MobileTokenDeviceMeta;
use App\Support\OnlineUserStats;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MobileDeviceSummaryService
{
    /**
     * @return array{
     *     rows: Collection<int, array<string, mixed>>,
     *     stats: array{total: int, online: int, with_imei: int, bound: int, unbound: int, missing_meta: int},
     *     model_usage: Collection<int, array{brand: string, model: string, count: int}>
     * }
     */
    public function summarize(?string $search = null, string $status = 'all'): array
    {
        $rows = $this->deviceRows();

        $search = trim((string) $search);
        if ($search !== '') {
            $needle = Str::lower($search);
            $rows = $rows->filter(function (array $row) use ($needle) {
                foreach (['employee_name', 'uname', 'user_code', 'imei', 'brand', 'model', 'os_label'] as $key) {
                    if (str_contains(Str::lower((string) ($row[$key] ?? '')), $needle)) {
                        return true;
                    }
                }

                return false;
            })->values();
        }

        $stats = [
            'total' => $rows->count(),
            'online' => $rows->where('is_online', true)->count(),
            'with_imei' => $rows->filter(fn (array $row) => filled($row['imei']))->count(),
            'bound' => $rows->where('imei_bound', true)->count(),
            'unbound' => $rows->where('imei_bound', false)->count(),
            'missing_meta' => $rows->filter(fn (array $row) => $row['model'] === null && $row['os_version'] === null)->count(),
        ];

        $filtered = match ($status) {
            'online' => $rows->where('is_online', true)->values(),
            'bound' => $rows->where('imei_bound', true)->values(),
            'unbound', 'no_imei' => $rows->where('imei_bound', false)->values(),
            'imei' => $rows->filter(fn (array $row) => filled($row['imei']))->values(),
            default => $rows,
        };

        return [
            'rows' => $filtered,
            'stats' => $stats,
            'model_usage' => $this->modelUsage($rows),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array{brand: string, model: string, count: int}>
     */
    private function modelUsage(Collection $rows): Collection
    {
        return $rows
            ->filter(fn (array $row) => filled($row['brand']) || filled($row['model']))
            ->groupBy(function (array $row) {
                return ($row['brand'] ?: 'ไม่ทราบยี่ห้อ')."\0".($row['model'] ?: 'ไม่ทราบรุ่น');
            })
            ->map(function (Collection $group, string $key) {
                [$brand, $model] = explode("\0", $key, 2);

                return [
                    'brand' => $brand,
                    'model' => $model,
                    'count' => $group->count(),
                ];
            })
            ->sortByDesc('count')
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function deviceRows(): Collection
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return collect();
        }

        $tokensByUser = $this->mergedMobileTokensByUserId();
        $lastSeenByUser = MobileDeviceLastSeen::allByUserId();
        $registrationImeiByUser = $this->latestRegistrationDeviceIdByUserId();
        $idleMinutes = OnlineUserStats::idleMinutes();
        $cutoff = now()->subMinutes($idleMinutes);

        $userIds = collect($tokensByUser)->keys()
            ->merge(array_keys($lastSeenByUser))
            ->merge(array_keys($registrationImeiByUser))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $users = User::query()
            ->select(['id', 'uname', 'full_name', 'user_code', 'email', 'mobile_device_id', 'mobile_device_note', 'inactive'])
            ->where(function ($q) use ($userIds) {
                $q->whereNotNull('mobile_device_id')->where('mobile_device_id', '!=', '');
                if ($userIds !== []) {
                    $q->orWhereIn('id', $userIds);
                }
            })
            ->orderBy('full_name')
            ->orderBy('uname')
            ->get();

        return $users
            ->map(function (User $user) use ($tokensByUser, $lastSeenByUser, $registrationImeiByUser, $cutoff) {
                $uid = (int) $user->id;
                $token = $tokensByUser[$uid] ?? [];
                $seen = $lastSeenByUser[$uid] ?? [];
                $merged = MobileDeviceLastSeen::merge($seen, $token);

                $boundImei = trim((string) ($user->mobile_device_id ?? ''));
                $boundImei = $boundImei !== '' ? $boundImei : null;
                $seenImei = $merged['device_id'] ?? null;
                $regImei = $registrationImeiByUser[$uid] ?? null;
                $imei = $boundImei ?? $seenImei ?? $regImei;
                $imeiBound = $boundImei !== null;

                $model = $merged['device_model'] ?? null;
                $note = trim((string) ($user->mobile_device_note ?? ''));
                $brand = $merged['device_brand']
                    ?? DeviceBrand::inferFromText($model)
                    ?? DeviceBrand::inferFromText($note);
                $platform = $merged['device_platform'] ?? null;
                $osVersion = $merged['os_version'] ?? null;
                $osSdk = $merged['os_sdk'] ?? null;
                if ($platform === null && ($osVersion !== null || $osSdk !== null)) {
                    $platform = 'android';
                }
                $lastActive = $token['last_active_at'] ?? null;
                if (! $lastActive instanceof Carbon && ! empty($seen['seen_at'])) {
                    $lastActive = Carbon::parse($seen['seen_at']);
                }
                $isOnline = $lastActive instanceof Carbon && $lastActive->gte($cutoff);

                if ($imei === null && $model === null && $osVersion === null && $token === [] && $seen === []) {
                    return null;
                }

                return [
                    'user_id' => $uid,
                    'employee_name' => $user->full_name ?: $user->uname,
                    'uname' => $user->uname,
                    'user_code' => $user->user_code,
                    'email' => $user->email,
                    'inactive' => (int) $user->inactive === 1,
                    'imei' => $imei,
                    'imei_bound' => $imeiBound,
                    'device_note' => $note !== '' ? $note : null,
                    'brand' => $brand,
                    'model' => $model,
                    'device_platform' => $platform,
                    'os_version' => $osVersion,
                    'os_sdk' => $osSdk,
                    'os_label' => MobileTokenDeviceMeta::displayLabel($platform, $osVersion, $osSdk),
                    'app_version' => $merged['app_version'] ?? null,
                    'last_active_at' => $lastActive,
                    'is_online' => $isOnline,
                    'login_method' => $token['login_method'] ?? null,
                    'login_method_label' => $token['login_method_label'] ?? null,
                ];
            })
            ->filter()
            ->sortBy([
                ['is_online', 'desc'],
                ['employee_name', 'asc'],
            ])
            ->values();
    }

    /**
     * Newest token wins for activity; non-empty device fields are filled from any token.
     *
     * @return array<int, array<string, mixed>>
     */
    private function mergedMobileTokensByUserId(): array
    {
        if (! SchemaCache::hasTable('personal_access_tokens')) {
            return [];
        }

        $hasDeviceMeta = SchemaCache::hasColumn('personal_access_tokens', 'os_version');
        $hasBrand = SchemaCache::hasColumn('personal_access_tokens', 'device_brand');
        $hasDeviceId = SchemaCache::hasColumn('personal_access_tokens', 'device_id');
        $hasLoginMeta = SchemaCache::hasColumn('personal_access_tokens', 'login_method');

        $select = [
            't.id',
            't.tokenable_id as user_id',
            't.last_used_at',
            't.updated_at',
            't.created_at',
        ];
        if ($hasLoginMeta) {
            $select[] = 't.login_method';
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
        if ($hasBrand) {
            $select[] = 't.device_brand';
        }
        if ($hasDeviceId) {
            $select[] = 't.device_id';
        }

        $rows = DB::table('personal_access_tokens as t')
            ->whereIn('t.tokenable_type', [MyUser::class, User::class])
            ->where('t.name', OnlineUserStats::MOBILE_TOKEN_NAME)
            ->orderByRaw('COALESCE(t.last_used_at, t.updated_at, t.created_at) DESC')
            ->orderByDesc('t.id')
            ->select($select)
            ->get();

        $byUser = [];
        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            $lastUsed = ! empty($row->last_used_at) ? Carbon::parse($row->last_used_at) : null;
            $updated = ! empty($row->updated_at) ? Carbon::parse($row->updated_at) : null;
            $created = ! empty($row->created_at) ? Carbon::parse($row->created_at) : null;
            $lastActive = $lastUsed ?? $updated ?? $created;

            $loginMethod = $hasLoginMeta ? ($row->login_method ?? null) : null;
            $piece = [
                'device_platform' => $hasDeviceMeta ? ($row->device_platform ?? null) : null,
                'os_version' => $hasDeviceMeta ? ($row->os_version ?? null) : null,
                'os_sdk' => $hasDeviceMeta && $row->os_sdk !== null ? (int) $row->os_sdk : null,
                'device_model' => $hasDeviceMeta ? ($row->device_model ?? null) : null,
                'device_brand' => $hasBrand ? ($row->device_brand ?? null) : null,
                'device_id' => $hasDeviceId ? ($row->device_id ?? null) : null,
                'app_version' => $hasDeviceMeta ? ($row->app_version ?? null) : null,
                'login_method' => $loginMethod,
                'login_method_label' => \App\Services\Mobile\MobileAuthService::loginMethodLabel($loginMethod),
                'last_active_at' => $lastActive,
            ];

            if (! isset($byUser[$uid])) {
                $byUser[$uid] = $piece;

                continue;
            }

            $previous = $byUser[$uid];
            $byUser[$uid] = array_merge($previous, MobileDeviceLastSeen::merge($piece, $previous));
        }

        return $byUser;
    }

    /**
     * @return array<int, string>
     */
    private function latestRegistrationDeviceIdByUserId(): array
    {
        if (! SchemaCache::hasTable('tb_mobile_device_registration_requests')) {
            return [];
        }

        $rows = DB::table('tb_mobile_device_registration_requests')
            ->whereNotNull('user_id')
            ->whereNotNull('device_id')
            ->where('device_id', '!=', '')
            ->orderByDesc('id')
            ->get(['user_id', 'device_id']);

        $out = [];
        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            if (isset($out[$uid])) {
                continue;
            }
            $out[$uid] = (string) $row->device_id;
        }

        return $out;
    }
}
