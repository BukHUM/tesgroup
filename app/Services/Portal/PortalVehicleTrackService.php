<?php

namespace App\Services\Portal;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Support\PortalVehicleTrackMessages;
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
     * งานที่ควรแสดงบนแผนที่ (ติดตามได้อยู่ — ลำดับออกเดินทางล่าสุด)
     */
    public function liveTransactionForHospital(int $hospitalId): ?Transaction
    {
        $incoming = $this->findActiveDepartureToHospital($hospitalId);
        if ($incoming) {
            return $incoming;
        }

        foreach ($this->candidatesForHospital($hospitalId) as $row) {
            if ($row['tracking']['can_poll']) {
                return $row['transaction'];
            }
        }

        return null;
    }

    /**
     * ข้อความสถานะสำหรับลูกค้า (หัวข้อ + รายละเอียด + บรรทัดแจ้ง LINE)
     *
     * @return array{
     *   situation: string,
     *   headline: string,
     *   detail: string,
     *   subline: string,
     *   badge_class: string,
     *   show_vehicle: bool,
     *   ref_no: ?string,
     *   tracking_label: string
     * }
     */
    public function buildDisplayContext(int $hospitalId, string $customerHospitalName = ''): array
    {
        $live = $this->liveTransactionForHospital($hospitalId);
        if ($live) {
            $tracking = $this->resolve($live);
            $context = PortalVehicleTrackMessages::live($tracking['label']);
            $context['ref_no'] = $live->ref_no ? (string) $live->display_ref_no : null;
            $context['tracking_label'] = $tracking['label'];

            return $context;
        }

        $candidates = $this->candidatesForHospital($hospitalId);
        $pendingRow = $candidates->first(fn (array $row) => $row['tracking']['state'] === self::STATE_PENDING);
        $arrivedRow = $candidates->first(fn (array $row) => $row['tracking']['state'] === self::STATE_ARRIVED);

        $elsewhere = $this->findActiveDepartureElsewhere($hospitalId);
        if ($elsewhere) {
            $otherName = $this->destinationHospitalName($elsewhere) ?? 'ลูกค้ารายอื่น';
            $context = PortalVehicleTrackMessages::queued($otherName, $pendingRow !== null);
            $context['ref_no'] = $pendingRow ? (string) $pendingRow['transaction']->display_ref_no : null;
            $context['tracking_label'] = 'กำลังให้บริการลูกค้ารายอื่น';

            return $context;
        }

        if ($arrivedRow) {
            $context = PortalVehicleTrackMessages::arrived();
            $context['ref_no'] = (string) $arrivedRow['transaction']->display_ref_no;
            $context['tracking_label'] = $arrivedRow['tracking']['label'];

            return $context;
        }

        if ($pendingRow) {
            $tx = $pendingRow['transaction'];
            $timeIn = $tx->time_in ? substr((string) $tx->time_in, 0, 5) : null;
            $context = PortalVehicleTrackMessages::pending($timeIn);
            $context['ref_no'] = (string) $tx->display_ref_no;
            $context['tracking_label'] = $pendingRow['tracking']['label'];

            return $context;
        }

        if ($candidates->isEmpty()) {
            $context = PortalVehicleTrackMessages::noJob();
            $context['ref_no'] = null;
            $context['tracking_label'] = 'ไม่มีงานวันนี้';

            return $context;
        }

        $fallback = $candidates->first();
        $context = PortalVehicleTrackMessages::finished($fallback['tracking']['message']);
        $context['ref_no'] = (string) $fallback['transaction']->display_ref_no;
        $context['tracking_label'] = $fallback['tracking']['label'];

        return $context;
    }

    /**
     * @return array{transaction: ?Transaction, tracking: array<string, mixed>}
     */
    public function snapshotForHospital(int $hospitalId): array
    {
        $live = $this->liveTransactionForHospital($hospitalId);
        if ($live) {
            return [
                'transaction' => $live,
                'tracking' => $this->resolve($live),
            ];
        }

        $candidates = $this->candidatesForHospital($hospitalId);

        foreach ($candidates as $row) {
            if ($row['tracking']['state'] === self::STATE_PENDING) {
                return $row;
            }
        }

        foreach ($candidates as $row) {
            if (in_array($row['tracking']['state'], [self::STATE_ARRIVED, self::STATE_STALE, self::STATE_FINISHED], true)) {
                return $row;
            }
        }

        return [
            'transaction' => null,
            'tracking' => $this->state(
                self::STATE_PENDING,
                'ไม่มีรถที่ติดตามได้',
                'เมื่อทีม TES เริ่มเดินทางมา จะแสดงตำแหน่งรถบนแผนที่นี้',
                canOpenMap: false,
            ),
        ];
    }

    /**
     * รายการงานวันนี้และที่กำลังดำเนินการ — เรียงให้ติดตามได้อยู่บนสุด
     *
     * @return Collection<int, array{transaction: Transaction, tracking: array<string, mixed>}>
     */
    public function candidatesForHospital(int $hospitalId): Collection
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

    /** @deprecated ใช้ candidatesForHospital */
    public function listForHospital(int $hospitalId): Collection
    {
        return $this->candidatesForHospital($hospitalId);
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

    public function destinationHospitalId(object $transaction): int
    {
        $next = (int) ($transaction->next_hospital_id ?? 0);
        if ($next > 0) {
            return $next;
        }

        return (int) ($transaction->hospital_id ?? 0);
    }

    private function findActiveDepartureToHospital(int $hospitalId): ?Transaction
    {
        return $this->findActiveDepartures()
            ->first(fn (Transaction $t) => $this->destinationHospitalId($t) === $hospitalId
                && $this->resolve($t)['can_poll']);
    }

    private function findActiveDepartureElsewhere(int $hospitalId): ?Transaction
    {
        return $this->findActiveDepartures()
            ->first(fn (Transaction $t) => $this->destinationHospitalId($t) !== $hospitalId
                && $this->resolve($t)['can_poll']);
    }

    /**
     * @return Collection<int, Transaction>
     */
    private function findActiveDepartures(): Collection
    {
        $today = now()->startOfDay()->toDateString();

        return Transaction::query()
            ->where('inactive', 0)
            ->whereNotNull('departure_started_at')
            ->whereNull('checked_in_at')
            ->whereNull('completed_at')
            ->whereDate('doc_date', '<=', $today)
            ->orderByDesc('driver_location_at')
            ->get([
                'id',
                'ref_no',
                'hospital_id',
                'next_hospital_id',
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
    }

    private function destinationHospitalName(Transaction $transaction): ?string
    {
        $id = $this->destinationHospitalId($transaction);
        if ($id <= 0) {
            return null;
        }

        return Hospital::query()->whereKey($id)->value('hospital_name');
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
