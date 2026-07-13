<?php

namespace App\Services\Mobile;

use App\Models\User;

/**
 * พนักงานฝ่ายปฏิบัติการโรงกำจัด (EQM) — กฎเช็คอินบัตรพนักงานแยกจากพนักงานภาคสนาม
 */
class MobileFactoryOpsUserPolicy
{
    public function __construct(
        private readonly MobileRemoteConfigService $mobileConfig,
    ) {}

    public function isFactoryOpsUser(User $user): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return false;
        }

        $ids = $this->departmentIds();
        if ($ids === []) {
            return false;
        }

        return array_intersect($user->departmentIds(), $ids) !== [];
    }

    /**
     * ไม่บังคับล็อกเมนูหน้าแรกด้วยการสแกนบัตรพนักงาน (emp)
     */
    public function shouldExemptFromEmployeeCheckinGate(User $user): bool
    {
        if (! $this->isFactoryOpsUser($user)) {
            return false;
        }

        return ! $this->mobileConfig->factoryOpsRequireEmployeeCheckin();
    }

    /**
     * @return list<string>
     */
    public function departmentIds(): array
    {
        $raw = config('mobile.factory_ops_department_ids', ['201']);

        return array_values(array_unique(array_map(
            static fn ($id) => trim((string) $id),
            is_array($raw) ? $raw : [],
        )));
    }
}
