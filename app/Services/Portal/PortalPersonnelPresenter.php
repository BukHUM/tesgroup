<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionPersonnelService;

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

    public function resolvedDriverName(Transaction $transaction): ?string
    {
        return $this->driverName(app(TransactionPersonnelService::class)->resolveDriverUser($transaction));
    }

    /**
     * @return list<string>
     */
    public function workerNames(Transaction $transaction): array
    {
        return app(TransactionPersonnelService::class)
            ->resolveWorkerUsers($transaction)
            ->map(fn (User $user) => $this->driverName($user))
            ->filter()
            ->values()
            ->all();
    }
}
