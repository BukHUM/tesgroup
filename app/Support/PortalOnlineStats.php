<?php

namespace App\Support;

use App\Support\SchemaCache;

use App\Models\Hospital;
use App\Services\Portal\PortalPresenceService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * สถิติลูกค้าพอร์ทัลออนไลน์ — จาก tb_portal_online_presence
 */
class PortalOnlineStats
{
    /**
     * @return array{
     *     portal_customers: int,
     *     portal_sessions: int,
     *     portal_hospitals: int,
     *     time_th: string,
     *     generated_at: string,
     *     idle_minutes: int,
     *     available: bool
     * }
     */
    public static function snapshot(): array
    {
        // อย่า prune ทุก request ของ dashboard — ทำอย่างมากทุก 5 นาที
        if (Cache::add('portal_presence_prune_throttle', 1, 300)) {
            PortalPresenceService::pruneExpired();
        }

        if (! self::available()) {
            return [
                'portal_customers' => 0,
                'portal_sessions' => 0,
                'portal_hospitals' => 0,
                'time_th' => now()->format('H:i:s'),
                'generated_at' => now()->toIso8601String(),
                'idle_minutes' => OnlineUserStats::idleMinutes(),
                'available' => false,
            ];
        }

        $cutoff = now()->subMinutes(OnlineUserStats::idleMinutes());
        $rows = self::activeQuery($cutoff)->get();

        return [
            'portal_customers' => $rows->pluck('subject_key')->unique()->count(),
            'portal_sessions' => $rows->count(),
            'portal_hospitals' => $rows->pluck('hospital_id')->filter()->unique()->count(),
            'time_th' => now()->format('H:i:s'),
            'generated_at' => now()->toIso8601String(),
            'idle_minutes' => OnlineUserStats::idleMinutes(),
            'available' => true,
        ];
    }

    /**
     * @return array{
     *     portal_sessions: Collection<int, array<string, mixed>>,
     *     idle_minutes: int,
     *     generated_at: Carbon,
     *     available: bool
     * }
     */
    public static function detail(): array
    {
        PortalPresenceService::pruneExpired();

        return [
            'portal_sessions' => self::collectActiveSessions(),
            'idle_minutes' => OnlineUserStats::idleMinutes(),
            'generated_at' => now(),
            'available' => self::available(),
        ];
    }

    public static function available(): bool
    {
        return PortalPresenceService::isAvailable();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected static function collectActiveSessions(): Collection
    {
        if (! self::available()) {
            return collect();
        }

        $cutoff = now()->subMinutes(OnlineUserStats::idleMinutes());
        $hospitalNames = self::hospitalNamesMap();

        return self::activeQuery($cutoff)
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(function ($row) use ($hospitalNames) {
                $hospitalId = $row->hospital_id ? (int) $row->hospital_id : null;
                $last = Carbon::parse($row->last_seen_at, config('app.timezone', 'Asia/Bangkok'));

                return [
                    'session_key' => $row->session_id,
                    'subject_key' => $row->subject_key,
                    'display_name' => $row->display_name ?: self::fallbackDisplayName(
                        (string) $row->auth_type,
                        (string) ($row->line_user_id ?? ''),
                        (string) ($row->email ?? ''),
                    ),
                    'auth_type' => $row->auth_type,
                    'auth_type_label' => self::authTypeLabel((string) $row->auth_type),
                    'line_user_id' => $row->line_user_id,
                    'email' => $row->email,
                    'hospital_id' => $hospitalId,
                    'hospital_name' => $hospitalId
                        ? ($hospitalNames[$hospitalId] ?? 'รพ. #'.$hospitalId)
                        : '—',
                    'ip_address' => $row->ip_address,
                    'user_agent' => $row->user_agent,
                    'user_agent_short' => self::shortUserAgent($row->user_agent),
                    'last_activity_at' => $last,
                    'channel' => 'portal',
                    'channel_label' => 'พอร์ทัลลูกค้า',
                ];
            });
    }

    protected static function activeQuery(Carbon $cutoff)
    {
        return DB::table(PortalPresenceService::table())
            ->where('last_seen_at', '>=', $cutoff);
    }

    protected static function fallbackDisplayName(string $authType, string $lineId, string $email): string
    {
        if ($authType === 'line' && $lineId !== '') {
            return 'LINE · '.Str::limit($lineId, 16);
        }
        if ($email !== '') {
            return $email;
        }

        return 'ลูกค้าพอร์ทัล';
    }

    protected static function authTypeLabel(string $authType): string
    {
        return match ($authType) {
            'line' => 'LINE',
            'web', 'email' => 'อีเมล',
            default => $authType !== '' ? $authType : '—',
        };
    }

    /**
     * @return array<int, string>
     */
    protected static function hospitalNamesMap(): array
    {
        if (! SchemaCache::hasTable('tb_hospital')) {
            return [];
        }

        return Hospital::query()
            ->pluck('hospital_name', 'id')
            ->map(fn ($name) => (string) $name)
            ->all();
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
