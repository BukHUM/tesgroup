<?php

namespace App\Services\Portal;

use App\Support\OnlineUserStats;
use App\Support\PortalSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Support\SchemaCache;
use Illuminate\Support\Str;

/**
 * บันทึกการใช้งานพอร์ทัลลูกค้าแบบ explicit (ไม่พึ่งการ parse ตาราง sessions)
 */
class PortalPresenceService
{
    public static function table(): string
    {
        return 'tb_portal_online_presence';
    }

    public static function isAvailable(): bool
    {
        return SchemaCache::hasTable(self::table());
    }

    public static function registerLogin(Request $request): void
    {
        if (! self::isAvailable() || ! PortalSession::isAuthenticated()) {
            return;
        }

        self::upsertFromSession($request);
    }

    public static function touch(Request $request): void
    {
        if (! self::isAvailable() || ! PortalSession::isAuthenticated()) {
            return;
        }

        $sessionId = session()->getId();
        if ($sessionId === '') {
            return;
        }

        $debounceKey = 'portal:presence:touch:'.$sessionId;
        if (Cache::has($debounceKey)) {
            return;
        }

        Cache::put($debounceKey, 1, now()->addSeconds(60));
        self::upsertFromSession($request);
    }

    public static function removeCurrentSession(): void
    {
        if (! self::isAvailable()) {
            return;
        }

        $sessionId = session()->getId();
        if ($sessionId !== '') {
            DB::table(self::table())->where('session_id', $sessionId)->delete();
        }
    }

    public static function pruneExpired(): void
    {
        if (! self::isAvailable()) {
            return;
        }

        DB::table(self::table())
            ->where('last_seen_at', '<', now()->subMinutes(OnlineUserStats::idleMinutes()))
            ->delete();
    }

    protected static function upsertFromSession(Request $request): void
    {
        $authType = (string) session(PortalSession::KEY_AUTH_TYPE, '');
        $lineId = (string) session(PortalSession::KEY_LINE_USER_ID, '');
        $email = (string) session(PortalSession::KEY_EMAIL, '');
        $subjectKey = self::subjectKey($authType, $lineId, $email);

        if ($subjectKey === '') {
            return;
        }

        $hospitalId = PortalSession::hospitalId();
        $now = now();

        DB::table(self::table())->updateOrInsert(
            ['session_id' => session()->getId()],
            [
                'subject_key' => $subjectKey,
                'auth_type' => $authType,
                'display_name' => session(PortalSession::KEY_DISPLAY_NAME),
                'line_user_id' => $lineId !== '' ? $lineId : null,
                'email' => $email !== '' ? $email : null,
                'hospital_id' => $hospitalId,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 500),
                'last_seen_at' => $now,
            ],
        );
    }

    public static function subjectKey(string $authType, string $lineId, string $email): string
    {
        if ($authType === 'line' && $lineId !== '') {
            return 'line:'.$lineId;
        }
        if ($email !== '') {
            return 'email:'.Str::lower($email);
        }

        return '';
    }
}
