<?php

namespace App\Support;

/**
 * Session สำหรับพอร์ทัลลูกค้า — แยจาก auth พนักงาน WTMS
 */
final class PortalSession
{
    public const KEY_AUTHENTICATED = 'portal.authenticated';

    public const KEY_AUTH_TYPE = 'portal.auth_type';

    public const KEY_LINE_USER_ID = 'portal.line_user_id';

    public const KEY_DISPLAY_NAME = 'portal.display_name';

    public const KEY_EMAIL = 'portal.email';

    public const KEY_HOSPITAL_ID = 'portal.hospital_id';

    public const KEY_HOSPITAL_IDS = 'portal.hospital_ids';

    /** รพ. ที่เลือกล่าสุด (session + cookie ต่อ subject) */
    public const KEY_LAST_HOSPITAL_ID = 'portal.last_hospital_id';

    public static function flush(): void
    {
        foreach ([
            self::KEY_AUTHENTICATED,
            self::KEY_AUTH_TYPE,
            self::KEY_LINE_USER_ID,
            self::KEY_DISPLAY_NAME,
            self::KEY_EMAIL,
            self::KEY_HOSPITAL_ID,
            self::KEY_HOSPITAL_IDS,
            self::KEY_LAST_HOSPITAL_ID,
        ] as $key) {
            session()->forget($key);
        }
    }

    public static function isAuthenticated(): bool
    {
        return (bool) session(self::KEY_AUTHENTICATED, false);
    }

    public static function hospitalId(): ?int
    {
        $id = session(self::KEY_HOSPITAL_ID);

        return $id !== null ? (int) $id : null;
    }

    /**
     * @return list<int>
     */
    public static function allowedHospitalIds(): array
    {
        $ids = session(self::KEY_HOSPITAL_IDS, []);

        return is_array($ids) ? array_values(array_map('intval', $ids)) : [];
    }

    public static function assertHospitalAllowed(int $hospitalId): void
    {
        if (! in_array($hospitalId, self::allowedHospitalIds(), true)) {
            abort(403, 'ไม่มีสิทธิ์เข้าถึงโรงพยาบาลนี้');
        }
    }
}
