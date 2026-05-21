<?php

namespace App\Support;

class UserWorkRoutePolicy
{
    /**
     * @return list<string>
     */
    public static function requiredDepartmentIds(): array
    {
        $ids = config('user_work_routes.required_department_ids', ['101', '501']);

        return array_values(array_unique(array_map(
            static fn ($id) => (string) $id,
            is_array($ids) ? $ids : []
        )));
    }

    /**
     * ตำแหน่งที่เลือกมีพนักงานเก็บขน/ขับรถหรือไม่ — ต้องเลือกสายงานอย่างน้อยหนึ่งรายการ
     *
     * @param  list<string>  $departmentIds
     */
    public static function departmentIdsRequireRoutes(array $departmentIds): bool
    {
        $required = self::requiredDepartmentIds();
        if ($required === []) {
            return false;
        }

        $selected = array_map(static fn ($id) => (string) $id, $departmentIds);

        return array_intersect($selected, $required) !== [];
    }
}
