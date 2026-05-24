<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserNotificationPreferenceService
{
    /**
     * ผู้ใช้ยอมรับการแจ้งเตือนช่องทางนี้สำหรับเหตุการณ์นี้หรือไม่ (ไม่มีแถว = ยอมรับ)
     */
    public function allows(int $userId, string $eventKey, string $channel): bool
    {
        if ($userId < 1) {
            return false;
        }

        $prefs = $this->prefsForUser($userId);

        $master = $prefs[$channel]['*'] ?? null;
        if ($master === false) {
            return false;
        }

        $specific = $prefs[$channel][$eventKey] ?? null;
        if ($specific !== null) {
            return $specific;
        }

        return true;
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function prefsForUser(int $userId): array
    {
        return Cache::remember($this->cacheKey($userId), 300, function () use ($userId) {
            $rows = DB::table('tb_user_notification_preferences')
                ->where('user_id', $userId)
                ->get();

            $out = ['web' => [], 'email' => []];
            foreach ($rows as $row) {
                $ch = (string) $row->channel;
                if (! isset($out[$ch])) {
                    $out[$ch] = [];
                }
                $out[$ch][(string) $row->event_key] = (bool) $row->enabled;
            }

            return $out;
        });
    }

    /**
     * @param  array{web?: array<string, bool>, email?: array<string, bool>}  $channels
     */
    public function syncForUser(int $userId, array $channels): void
    {
        DB::table('tb_user_notification_preferences')->where('user_id', $userId)->delete();

        $now = now();
        $inserts = [];

        foreach (['web', 'email'] as $channel) {
            if (! isset($channels[$channel]) || ! is_array($channels[$channel])) {
                continue;
            }
            foreach ($channels[$channel] as $eventKey => $enabled) {
                if ($enabled) {
                    continue;
                }
                $inserts[] = [
                    'user_id' => $userId,
                    'channel' => $channel,
                    'event_key' => (string) $eventKey,
                    'enabled' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($inserts !== []) {
            DB::table('tb_user_notification_preferences')->insert($inserts);
        }

        Cache::forget($this->cacheKey($userId));
    }

    /**
     * ค่าเริ่มต้นสำหรับฟอร์ม: ถ้าไม่มีแถว = เปิดทั้งหมด
     *
     * @return array{web: array<string, bool>, email: array<string, bool>}
     */
    public function formDefaults(int $userId): array
    {
        $stored = $this->prefsForUser($userId);
        $events = array_keys(config('notification.events', []));

        $web = ['*' => ($stored['web']['*'] ?? true)];
        $email = ['*' => ($stored['email']['*'] ?? true)];

        foreach ($events as $eventKey) {
            $web[$eventKey] = $stored['web'][$eventKey] ?? true;
            $email[$eventKey] = $stored['email'][$eventKey] ?? true;
        }

        return ['web' => $web, 'email' => $email];
    }

    private function cacheKey(int $userId): string
    {
        return 'user_notification_prefs:'.$userId;
    }
}
