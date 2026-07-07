<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Models\Transaction;
use App\Models\User;
use App\Services\TransactionPersonnelService;
use App\Support\CheckinTimeColumns;
use Illuminate\Support\Facades\DB;

/**
 * บังคับสแกนเข้างาน: คนขับสแกนบัตรตนเองก่อน — ทีมงานสแกนได้เฉพาะผู้ที่ผูกในแผนวันนี้
 */
class MobileCheckinEmployeeGuard
{
    public function __construct(
        private readonly TransactionPersonnelService $personnel = new TransactionPersonnelService,
    ) {}

    /**
     * @param  array{type: string, user_id: int, full_name?: string, user_code?: string}  $target
     */
    public function validateScan(
        ?User $gateUser,
        int $authUserId,
        int $targetUserId,
        array $target,
    ): ?string {
        if ($gateUser !== null && $gateUser->bypassesMobileEmployeeScope()) {
            return null;
        }

        if ($targetUserId === $authUserId) {
            return null;
        }

        if (! $this->driverCheckedInToday($authUserId)) {
            return $this->wrongEmployeeQrForDriverMessage($target);
        }

        $allowed = $this->allowedTeamWorkerIds($authUserId);
        if (! in_array($targetUserId, $allowed, true)) {
            return $this->notInDriverTeamMessage($target);
        }

        return null;
    }

    /**
     * พนักงานเก็บขนที่ผูกกับคนขับในรายการขนส่งวันนี้
     *
     * @return list<int>
     */
    public function allowedTeamWorkerIds(int $driverUserId, ?string $date = null): array
    {
        if ($driverUserId < 1 || ! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        $date = $date ?? now()->toDateString();

        $transactionIds = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->where('driver_id', $driverUserId)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->filter(fn (int $id) => $id > 0)
            ->values();

        if ($transactionIds->isEmpty()) {
            return [];
        }

        $workerIds = [];
        foreach ($transactionIds as $transactionId) {
            $transaction = Transaction::query()->find($transactionId);
            if ($transaction === null) {
                continue;
            }
            for ($seq = 1; $seq <= 5; $seq++) {
                $workerId = $this->personnel->resolveWorkerId($transaction, $seq);
                if ($workerId !== null && $workerId > 0) {
                    $workerIds[$workerId] = $workerId;
                }
            }
        }

        return array_values($workerIds);
    }

    public function driverCheckedInToday(int $userId): bool
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return false;
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('user_id', $userId)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, now()->toDateString());

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        return $query->exists();
    }

    /**
     * @param  array{type: string, user_id: int, full_name?: string, user_code?: string}  $target
     */
    public function wrongEmployeeQrForDriverMessage(array $target, ?string $qrcode = null): string
    {
        $who = $this->formatEmployeeLabel($target, $qrcode);

        return "บัตรพนักงานนี้เป็น {$who} ไม่ใช่บัตรของคุณ — กรุณาสแกนบัตรตนเองก่อน";
    }

    /**
     * @param  array{type: string, user_id: int, full_name?: string, user_code?: string}  $target
     */
    public function notInDriverTeamMessage(array $target, ?string $qrcode = null): string
    {
        $who = $this->formatEmployeeLabel($target, $qrcode);

        return "บัตรพนักงานนี้เป็น {$who} ไม่ได้อยู่ในทีมงานของคุณ — สแกนได้เฉพาะทีมที่ผูกในแผนงานวันนี้";
    }

    /**
     * @param  array{full_name?: string, user_code?: string}  $target
     */
    private function formatEmployeeLabel(array $target, ?string $qrcode = null): string
    {
        $name = trim((string) ($target['full_name'] ?? ''));
        $code = trim((string) ($target['user_code'] ?? ''));
        if ($code === '' && $qrcode !== null) {
            $code = trim($qrcode);
        }

        if ($name !== '' && $code !== '') {
            return "{$name} ({$code})";
        }

        if ($name !== '') {
            return $name;
        }

        if ($code !== '') {
            return $code;
        }

        return 'พนักงานอื่น';
    }
}
