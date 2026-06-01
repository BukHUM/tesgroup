<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * ติดตามตำแหน่งรถจากพิกัดมือถือพนักงาน — เฉพาะช่วงกำลังเดินทางมา รพ.
 * (ต่างจากลิงก์ LINE ตอนแจ้งออกเดินทาง ที่เป็นจุดตัดสินใจครั้งนั้น)
 */
class PortalVehicleTrackService
{
    public const STATE_LIVE = 'live';

    public const STATE_PENDING = 'pending';

    public const STATE_ARRIVED = 'arrived';

    public const STATE_FINISHED = 'finished';

    public const STATE_STALE = 'stale';

    public function isEnabled(): bool
    {
        return (bool) config('portal.features.vehicle_tracking', true);
    }

    /**
     * รายการงานวันนี้และที่กำลังดำเนินการ — เรียงให้ติดตามได้อยู่บนสุด
     *
     * @return Collection<int, array{transaction: Transaction, tracking: array<string, mixed>}>
     */
    public function listForHospital(int $hospitalId): Collection
    {
        $today = now()->startOfDay()->toDateString();

        $rows = Transaction::query()
            ->where('hospital_id', $hospitalId)
            ->where('inactive', 0)
            ->where(function (Builder $q) use ($today) {
                $q->whereDate('doc_date', $today)
                    ->orWhere(function (Builder $q2) use ($today) {
                        $q2->where('doc_date', '<=', $today)
                            ->whereNull('completed_at')
                            ->where(function (Builder $q3) {
                                $q3->whereNotNull('departure_started_at')
                                    ->orWhereNotNull('checked_in_at')
                                    ->orWhereNotNull('hospital_checked_out_at');
                            });
                    });
            })
            ->orderByRaw('CASE WHEN departure_started_at IS NOT NULL AND checked_in_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('departure_started_at')
            ->orderBy('time_in')
            ->get([
                'id',
                'ref_no',
                'doc_date',
                'time_in',
                'departure_started_at',
                'checked_in_at',
                'hospital_checked_out_at',
                'completed_at',
                'inactive',
                'line_near_arrival_sent_at',
                'driver_last_lat',
                'driver_last_lng',
                'driver_location_at',
                'track_token',
                'track_expires_at',
            ]);

        return $rows->map(fn (Transaction $t) => [
            'transaction' => $t,
            'tracking' => $this->resolve($t),
        ])->sortBy(fn (array $row) => $this->sortKey($row['tracking']))->values();
    }

    /**
     * @return array{
     *   state: string,
     *   label: string,
     *   message: string,
     *   can_open_map: bool,
     *   can_poll: bool,
     *   badge_class: string
     * }
     */
    public function resolve(object $transaction): array
    {
        if ((int) $transaction->inactive === 1) {
            return $this->state(
                self::STATE_FINISHED,
                'ยกเลิกแล้ว',
                'รายการนี้ถูกยกเลิก ไม่สามารถติดตามได้',
            );
        }

        if (TransactionListStatus::hasCompleted($transaction)) {
            return $this->state(
                self::STATE_FINISHED,
                'เสร็จสิ้นแล้ว',
                'งานเก็บขนเสร็จสมบูรณ์แล้ว ไม่แสดงตำแหน่งรถอีกต่อไป',
            );
        }

        if (TransactionListStatus::hasHospitalCheckedOut($transaction)) {
            return $this->state(
                self::STATE_FINISHED,
                'ออกจากโรงพยาบาลแล้ว',
                'รถออกจากโรงพยาบาลแล้ว ปิดการติดตามตำแหน่งเพื่อความเป็นส่วนตัวของพนักงาน',
            );
        }

        if (TransactionListStatus::hasCheckedIn($transaction)) {
            return $this->state(
                self::STATE_ARRIVED,
                'ถึงโรงพยาบาลแล้ว',
                'รถถึงหน้างานแล้ว ระบบหยุดส่งพิกัดจากมือถือพนักงาน — ไม่แสดงตำแหน่งระหว่างทางอีกต่อไป',
            );
        }

        if (empty($transaction->departure_started_at)) {
            return $this->state(
                self::STATE_PENDING,
                'ยังไม่เริ่มเดินทาง',
                'เมื่อทีม TES เริ่มเดินทางมา จะแสดงตำแหน่งล่าสุดที่นี่',
                canOpenMap: false,
            );
        }

        if (! $this->hasFreshDriverLocation($transaction)) {
            return $this->state(
                self::STATE_STALE,
                'ไม่มีพิกัดล่าสุด',
                'ไม่ได้รับตำแหน่งจากมือถือพนักงานแล้ว (อาจเช็คอินหรือจบกะแล้ว) ไม่สามารถติดตามตำแหน่งได้',
            );
        }

        if (! $this->hasActiveTrackToken($transaction)) {
            return $this->state(
                self::STATE_FINISHED,
                'ปิดการติดตามแล้ว',
                'การติดตามรายการนี้สิ้นสุดแล้ว',
            );
        }

        $phase = TransactionListStatus::resolveOperationalPhase($transaction);

        return [
            'state' => self::STATE_LIVE,
            'label' => $phase['label'],
            'message' => 'แสดงตำแหน่งล่าสุดจากมือถือพนักงาน (อัปเดตอัตโนมัติ)',
            'can_open_map' => true,
            'can_poll' => true,
            'badge_class' => 'bg-sky-100 text-sky-900',
        ];
    }

    public function canPollLive(object $transaction): bool
    {
        return $this->resolve($transaction)['can_poll'];
    }

    private function hasActiveTrackToken(object $transaction): bool
    {
        if (empty($transaction->track_token)) {
            return false;
        }

        if (! empty($transaction->completed_at)) {
            return false;
        }

        if (! empty($transaction->track_expires_at) && Carbon::parse($transaction->track_expires_at)->isPast()) {
            return false;
        }

        return ! empty($transaction->departure_started_at);
    }

    private function hasFreshDriverLocation(object $transaction): bool
    {
        if ($transaction->driver_last_lat === null || $transaction->driver_last_lng === null) {
            return false;
        }

        $at = $transaction->driver_location_at;
        if (! $at) {
            return false;
        }

        $maxAge = max(5, (int) config('portal.tracking.location_max_age_minutes', 20));

        return Carbon::parse($at)->gte(now()->subMinutes($maxAge));
    }

    /**
     * @return array{state: string, label: string, message: string, can_open_map: bool, can_poll: bool, badge_class: string}
     */
    private function state(
        string $state,
        string $label,
        string $message,
        bool $canOpenMap = false,
    ): array {
        $badge = match ($state) {
            self::STATE_LIVE => 'bg-sky-100 text-sky-900',
            self::STATE_PENDING => 'bg-gray-100 text-gray-700',
            self::STATE_ARRIVED => 'bg-green-100 text-green-800',
            self::STATE_STALE => 'bg-amber-100 text-amber-900',
            default => 'bg-gray-100 text-gray-600',
        };

        return [
            'state' => $state,
            'label' => $label,
            'message' => $message,
            'can_open_map' => $canOpenMap,
            'can_poll' => false,
            'badge_class' => $badge,
        ];
    }

    /**
     * @param  array<string, mixed>  $tracking
     */
    private function sortKey(array $tracking): int
    {
        return match ($tracking['state'] ?? '') {
            self::STATE_LIVE => 0,
            self::STATE_PENDING => 1,
            self::STATE_STALE => 2,
            self::STATE_ARRIVED => 3,
            default => 4,
        };
    }
}
