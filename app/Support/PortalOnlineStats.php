<?php

namespace App\Support;

use App\Models\Hospital;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * นับลูกค้าโรงพยาบาลที่ใช้พอร์ทัลออนไลน์ (session แยกจากบัญชีพนักงาน WTMS)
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

        $rows = self::collectActiveSessions();
        $subjects = [];
        $hospitals = [];
        foreach ($rows as $row) {
            if ($row['subject_key'] !== '') {
                $subjects[$row['subject_key']] = true;
            }
            if ($row['hospital_id'] > 0) {
                $hospitals[$row['hospital_id']] = true;
            }
        }

        return [
            'portal_customers' => count($subjects),
            'portal_sessions' => $rows->count(),
            'portal_hospitals' => count($hospitals),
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
        return [
            'portal_sessions' => self::collectActiveSessions(),
            'idle_minutes' => OnlineUserStats::idleMinutes(),
            'generated_at' => now(),
            'available' => self::available(),
        ];
    }

    public static function available(): bool
    {
        return OnlineUserStats::webSessionsAvailable();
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
        $ts = $cutoff->getTimestamp();

        $rawSessions = DB::table('sessions')
            ->whereNull('user_id')
            ->where('last_activity', '>=', $ts)
            ->where('payload', 'like', '%'.PortalSession::KEY_AUTHENTICATED.'%')
            ->orderByDesc('last_activity')
            ->get(['id', 'ip_address', 'user_agent', 'last_activity', 'payload']);

        $hospitalNames = self::hospitalNamesMap();

        return $rawSessions
            ->map(function ($row) use ($hospitalNames) {
                $payload = self::readSessionPayload((string) $row->payload);
                if (! ($payload[PortalSession::KEY_AUTHENTICATED] ?? false)) {
                    return null;
                }

                $authType = (string) ($payload[PortalSession::KEY_AUTH_TYPE] ?? '');
                $lineId = (string) ($payload[PortalSession::KEY_LINE_USER_ID] ?? '');
                $email = (string) ($payload[PortalSession::KEY_EMAIL] ?? '');
                $displayName = (string) ($payload[PortalSession::KEY_DISPLAY_NAME] ?? '');
                $hospitalId = (int) ($payload[PortalSession::KEY_HOSPITAL_ID] ?? 0);

                $subjectKey = self::subjectKey($authType, $lineId, $email);
                $last = Carbon::createFromTimestamp((int) $row->last_activity);

                return [
                    'session_key' => $row->id,
                    'subject_key' => $subjectKey,
                    'display_name' => $displayName !== '' ? $displayName : self::fallbackDisplayName($authType, $lineId, $email),
                    'auth_type' => $authType,
                    'auth_type_label' => self::authTypeLabel($authType),
                    'line_user_id' => $lineId !== '' ? $lineId : null,
                    'email' => $email !== '' ? $email : null,
                    'hospital_id' => $hospitalId > 0 ? $hospitalId : null,
                    'hospital_name' => $hospitalId > 0 ? ($hospitalNames[$hospitalId] ?? 'รพ. #'.$hospitalId) : '—',
                    'ip_address' => $row->ip_address,
                    'user_agent' => $row->user_agent,
                    'user_agent_short' => self::shortUserAgent($row->user_agent),
                    'last_activity_at' => $last,
                    'channel' => 'portal',
                    'channel_label' => 'พอร์ทัลลูกค้า',
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function readSessionPayload(string $raw): array
    {
        if ($raw === '') {
            return [];
        }

        $candidates = [$raw];
        $decoded = base64_decode($raw, true);
        if ($decoded !== false && $decoded !== $raw) {
            $candidates[] = $decoded;
        }

        foreach ($candidates as $blob) {
            $data = @unserialize($blob);
            if (is_array($data)) {
                return $data;
            }
        }

        return [];
    }

    protected static function subjectKey(string $authType, string $lineId, string $email): string
    {
        if ($authType === 'line' && $lineId !== '') {
            return 'line:'.$lineId;
        }
        if ($email !== '') {
            return 'email:'.Str::lower($email);
        }

        return '';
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
            'email' => 'อีเมล',
            default => $authType !== '' ? $authType : '—',
        };
    }

    /**
     * @return array<int, string>
     */
    protected static function hospitalNamesMap(): array
    {
        if (! Schema::hasTable('tb_hospital')) {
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
