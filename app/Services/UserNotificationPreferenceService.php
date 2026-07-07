<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class UserNotificationPreferenceService
{
    /** @var array<int, array<string, array<string, bool>>> */
    private array $requestPrefs = [];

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
     * @param  list<int>  $userIds
     * @return list<int>
     */
    public function filterAllowedUserIds(array $userIds, string $eventKey, string $channel): array
    {
        $userIds = array_values(array_unique(array_filter(
            array_map('intval', $userIds),
            fn (int $id) => $id > 0,
        )));

        if ($userIds === []) {
            return [];
        }

        $this->loadPrefsForUsers($userIds);

        return array_values(array_filter(
            $userIds,
            fn (int $id) => $this->allows($id, $eventKey, $channel),
        ));
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public function prefsForUser(int $userId): array
    {
        if (array_key_exists($userId, $this->requestPrefs)) {
            return $this->requestPrefs[$userId];
        }

        $prefs = Cache::remember($this->cacheKey($userId), 300, function () use ($userId) {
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

        $this->requestPrefs[$userId] = $prefs;

        return $prefs;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function loadPrefsForUsers(array $userIds): void
    {
        $missing = array_values(array_filter(
            array_unique(array_map('intval', $userIds)),
            fn (int $id) => $id > 0 && ! array_key_exists($id, $this->requestPrefs),
        ));

        if ($missing === []) {
            return;
        }

        $rows = DB::table('tb_user_notification_preferences')
            ->whereIn('user_id', $missing)
            ->get();

        foreach ($missing as $userId) {
            $this->requestPrefs[$userId] = ['web' => [], 'email' => []];
        }

        foreach ($rows as $row) {
            $userId = (int) $row->user_id;
            $ch = (string) $row->channel;
            if (! isset($this->requestPrefs[$userId][$ch])) {
                $this->requestPrefs[$userId][$ch] = [];
            }
            $this->requestPrefs[$userId][$ch][(string) $row->event_key] = (bool) $row->enabled;
        }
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

        unset($this->requestPrefs[$userId]);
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
