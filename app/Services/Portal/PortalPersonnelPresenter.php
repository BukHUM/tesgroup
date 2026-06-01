<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Models\User;

/**
 * แสดงเฉพาะชื่อคนขับ/ผู้เก็บ (D5) — ไม่ส่งรหัสหรือข้อมูลภายใน
 */
class PortalPersonnelPresenter
{
    public function driverName(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        $name = trim((string) ($user->display_name ?? $user->full_name ?? ''));

        return $name !== '' ? $name : null;
    }

    /**
     * @return list<string>
     */
    public function workerNames(Transaction $transaction): array
    {
        $names = [];

        foreach ([1, 2, 3, 4, 5] as $slot) {
            $relation = 'worker'.$slot;
            if (! $transaction->relationLoaded($relation)) {
                continue;
            }
            $user = $transaction->{$relation};
            $name = $this->driverName($user);
            if ($name !== null) {
                $names[] = $name;
            }
        }

        if ($names !== []) {
            return array_values(array_unique($names));
        }

        return $names;
    }
}
