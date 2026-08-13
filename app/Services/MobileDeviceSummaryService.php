<?php

namespace App\Services;

use App\Models\MyUser;
use App\Models\User;
use App\Support\DeviceBrand;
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
     *     stats: array{total: int, online: int, with_imei: int, missing_meta: int}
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
            'missing_meta' => $rows->filter(fn (array $row) => $row['model'] === null && $row['os_version'] === null)->count(),
        ];

        $filtered = match ($status) {
            'online' => $rows->where('is_online', true)->values(),
            'imei' => $rows->filter(fn (array $row) => filled($row['imei']))->values(),
            'no_imei' => $rows->filter(fn (array $row) => ! filled($row['imei']))->values(),
            default => $rows,
        };

        return [
            'rows' => $filtered,
            'stats' => $stats,
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function deviceRows(): Collection
    {
        if (! SchemaCache::hasTable('tb_user')) {
            return collect();
        }

        $tokensByUser = $this->latestMobileTokensByUserId();
        $idleMinutes = OnlineUserStats::idleMinutes();
        $cutoff = now()->subMinutes($idleMinutes);

        $users = User::query()
            ->select(['id', 'uname', 'full_name', 'user_code', 'email', 'mobile_device_id', 'mobile_device_note', 'inactive'])
            ->orderBy('full_name')
            ->orderBy('uname')
            ->get();

        return $users
            ->map(function (User $user) use ($tokensByUser, $cutoff) {
                $token = $tokensByUser[(int) $user->id] ?? null;
                $imei = $user->mobile_device_id ? trim((string) $user->mobile_device_id) : null;
                if ($imei === '') {
                    $imei = null;
                }

                if ($imei === null && $token === null) {
                    return null;
                }

                $model = $token['device_model'] ?? null;
                $brand = $token['device_brand'] ?? DeviceBrand::inferFromModel($model);
                $platform = $token['device_platform'] ?? null;
                $osVersion = $token['os_version'] ?? null;
                $osSdk = $token['os_sdk'] ?? null;
                $lastActive = $token['last_active_at'] ?? null;
                $isOnline = $lastActive instanceof Carbon && $lastActive->gte($cutoff);

                return [
                    'user_id' => (int) $user->id,
                    'employee_name' => $user->full_name ?: $user->uname,
                    'uname' => $user->uname,
                    'user_code' => $user->user_code,
                    'email' => $user->email,
                    'inactive' => (int) $user->inactive === 1,
                    'imei' => $imei,
                    'device_note' => $user->mobile_device_note,
                    'brand' => $brand,
                    'model' => $model,
                    'device_platform' => $platform,
                    'os_version' => $osVersion,
                    'os_sdk' => $osSdk,
                    'os_label' => MobileTokenDeviceMeta::displayLabel($platform, $osVersion, $osSdk),
                    'app_version' => $token['app_version'] ?? null,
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
     * @return array<int, array<string, mixed>>
     */
    private function latestMobileTokensByUserId(): array
    {
        if (! SchemaCache::hasTable('personal_access_tokens')) {
            return [];
        }

        $hasDeviceMeta = SchemaCache::hasColumn('personal_access_tokens', 'os_version');
        $hasBrand = SchemaCache::hasColumn('personal_access_tokens', 'device_brand');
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

        $rows = DB::table('personal_access_tokens as t')
            ->whereIn('t.tokenable_type', [MyUser::class, User::class])
            ->where('t.name', OnlineUserStats::MOBILE_TOKEN_NAME)
            ->where(function ($q) {
                $q->whereNull('t.expires_at')
                    ->orWhere('t.expires_at', '>', now());
            })
            ->orderByRaw('COALESCE(t.last_used_at, t.updated_at, t.created_at) DESC')
            ->orderByDesc('t.id')
            ->select($select)
            ->get();

        $byUser = [];
        foreach ($rows as $row) {
            $uid = (int) $row->user_id;
            if (isset($byUser[$uid])) {
                continue;
            }

            $lastUsed = ! empty($row->last_used_at) ? Carbon::parse($row->last_used_at) : null;
            $updated = ! empty($row->updated_at) ? Carbon::parse($row->updated_at) : null;
            $created = ! empty($row->created_at) ? Carbon::parse($row->created_at) : null;
            $lastActive = $lastUsed ?? $updated ?? $created;

            $loginMethod = $hasLoginMeta ? ($row->login_method ?? null) : null;
            $model = $hasDeviceMeta ? ($row->device_model ?? null) : null;
            $brand = $hasBrand ? ($row->device_brand ?? null) : null;
            if ($brand === null || $brand === '') {
                $brand = DeviceBrand::inferFromModel($model);
            }

            $byUser[$uid] = [
                'device_platform' => $hasDeviceMeta ? ($row->device_platform ?? null) : null,
                'os_version' => $hasDeviceMeta ? ($row->os_version ?? null) : null,
                'os_sdk' => $hasDeviceMeta && $row->os_sdk !== null ? (int) $row->os_sdk : null,
                'device_model' => $model,
                'device_brand' => $brand,
                'app_version' => $hasDeviceMeta ? ($row->app_version ?? null) : null,
                'login_method' => $loginMethod,
                'login_method_label' => \App\Services\Mobile\MobileAuthService::loginMethodLabel($loginMethod),
                'last_active_at' => $lastActive,
            ];
        }

        return $byUser;
    }
}
