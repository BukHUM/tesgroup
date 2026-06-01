<?php

namespace App\Services\Portal;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Services\ChannelSettingsService;
use App\Support\GeoDistance;
use App\Support\PortalVehicleTrackMessages;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * ติดตามตำแหน่งรถบนพอร์ทัล — มือถือจริงเมื่อมี; ก่อนเช็คอินใช้พิกัดทดสอบจากเว็บได้
 */
class PortalVehicleTrackService
{
    public const STATE_LIVE = 'live';

    public const STATE_PENDING = 'pending';

    public const STATE_ARRIVED = 'arrived';

    public const STATE_FINISHED = 'finished';

    public const POSITION_NONE = 'none';

    public const POSITION_MOBILE = 'mobile';

    public const POSITION_TEST = 'test';

    public function isEnabled(): bool
    {
        return (bool) config('portal.features.vehicle_tracking', true);
    }

    /**
     * รายการงานที่ใช้เป็นบริบทแผนที่ (รวมงานวันนี้ที่ยังไม่เริ่มเดินทาง)
     */
    public function focusTransactionForHospital(int $hospitalId): ?Transaction
    {
        $incoming = $this->findActiveDepartureToHospital($hospitalId);
        if ($incoming) {
            return $incoming;
        }

        foreach ($this->candidatesForHospital($hospitalId) as $row) {
            $tx = $row['transaction'];
            if ($this->resolveMapPosition($tx)['source'] !== self::POSITION_NONE) {
                return $tx;
            }
        }

        return null;
    }

    /** @deprecated ใช้ focusTransactionForHospital */
    public function liveTransactionForHospital(int $hospitalId): ?Transaction
    {
        return $this->focusTransactionForHospital($hospitalId);
    }

    /**
     * พิกัดแสดงบนแผนที่
     *
     * @return array{lat: ?float, lng: ?float, source: string, updated_at: ?string}
     */
    /**
     * แสดงเส้นทาง/ETA เมื่อกด «กำลังเดินทาง» มายัง รพ. นี้แล้ว (ยังไม่เช็คอิน)
     */
    public function isEnRouteToHospital(int $hospitalId, ?object $transaction): bool
    {
        if (! $transaction || empty($transaction->departure_started_at)) {
            return false;
        }

        if (TransactionListStatus::hasCheckedIn($transaction)
            || TransactionListStatus::hasCompleted($transaction)
            || TransactionListStatus::hasHospitalCheckedOut($transaction)) {
            return false;
        }

        return $this->destinationHospitalId($transaction) === $hospitalId;
    }

    public function resolveMapPosition(?object $transaction): array
    {
        if (! $transaction || (int) $transaction->inactive === 1) {
            return $this->emptyPosition();
        }

        if (TransactionListStatus::hasCompleted($transaction)
            || TransactionListStatus::hasHospitalCheckedOut($transaction)) {
            return $this->emptyPosition();
        }

        if (TransactionListStatus::hasCheckedIn($transaction)) {
            return $this->mobilePosition($transaction) ?? $this->emptyPosition();
        }

        return $this->mobilePosition($transaction)
            ?? $this->testPosition()
            ?? $this->emptyPosition();
    }

    /**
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
        $candidates = $this->candidatesForHospital($hospitalId);
        $pendingRow = $candidates->first(fn (array $row) => $row['tracking']['state'] === self::STATE_PENDING);
        $arrivedRow = $candidates->first(fn (array $row) => $row['tracking']['state'] === self::STATE_ARRIVED);
        $focus = $this->focusTransactionForHospital($hospitalId);
        $position = $focus ? $this->resolveMapPosition($focus) : $this->emptyPosition();

        $elsewhere = $this->findActiveDepartureElsewhere($hospitalId);
        if ($elsewhere && $this->hasWaitingJobForHospital($candidates)) {
            $otherName = $this->destinationHospitalName($elsewhere);
            $context = PortalVehicleTrackMessages::servingOtherCustomer(true, $otherName);
            $context['ref_no'] = $pendingRow
                ? (string) $pendingRow['transaction']->display_ref_no
                : ($arrivedRow ? (string) $arrivedRow['transaction']->display_ref_no : null);
            $context['tracking_label'] = 'กำลังให้บริการลูกค้ารายอื่น';
            $context['show_vehicle'] = $position['source'] !== self::POSITION_NONE;

            return $context;
        }

        if ($position['source'] === self::POSITION_MOBILE) {
            $phase = $focus ? TransactionListStatus::resolveOperationalPhase($focus) : ['label' => 'กำลังเดินทาง'];
            $context = TransactionListStatus::hasCheckedIn($focus ?? (object) [])
                ? PortalVehicleTrackMessages::arrivedWithMobile()
                : PortalVehicleTrackMessages::liveMobile($phase['label']);
            $context['ref_no'] = $focus ? (string) $focus->display_ref_no : null;
            $context['tracking_label'] = $phase['label'];

            return $context;
        }

        if ($position['source'] === self::POSITION_TEST && $focus) {
            $phase = TransactionListStatus::resolveOperationalPhase($focus);
            if (empty($focus->departure_started_at)) {
                $timeIn = $focus->time_in ? substr((string) $focus->time_in, 0, 5) : null;
                $context = PortalVehicleTrackMessages::pendingWithTestMap($timeIn);
                $context['tracking_label'] = 'แสดงตำแหน่งตัวอย่าง';
            } else {
                $context = PortalVehicleTrackMessages::liveWithTestMap($phase['label']);
                $context['tracking_label'] = $phase['label'];
            }
            $context['ref_no'] = (string) $focus->display_ref_no;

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
            if ($this->testPosition() === null) {
                $context['detail'] .= ' (ยังไม่ได้ตั้งพิกัดทดสอบในระบบ — ตั้งที่ การแจ้งเตือน → LINE)';
            }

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
        $focus = $this->focusTransactionForHospital($hospitalId);
        if ($focus) {
            return [
                'transaction' => $focus,
                'tracking' => $this->resolve($focus),
            ];
        }

        $candidates = $this->candidatesForHospital($hospitalId);
        foreach ($candidates as $row) {
            if ($row['tracking']['state'] === self::STATE_PENDING) {
                return $row;
            }
        }

        return [
            'transaction' => null,
            'tracking' => $this->state(
                self::STATE_PENDING,
                'ไม่มีงานวันนี้',
                'เมื่อมีงานเก็บขนตามแผน จะแสดงตำแหน่งบนแผนที่',
            ),
        ];
    }

    /**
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

        return $rows->map(fn (Transaction $t) => [
            'transaction' => $t,
            'tracking' => $this->resolve($t),
        ])->sortBy(fn (array $row) => $this->sortKey($row['tracking']))->values();
    }

    /** @deprecated */
    public function listForHospital(int $hospitalId): Collection
    {
        return $this->candidatesForHospital($hospitalId);
    }

    /**
     * สถานะข้อความ (ไม่ใช่กติกาพิกัดบนแผนที่)
     *
     * @return array{state: string, label: string, message: string, can_open_map: bool, can_poll: bool, badge_class: string}
     */
    public function resolve(object $transaction): array
    {
        if ((int) $transaction->inactive === 1) {
            return $this->state(self::STATE_FINISHED, 'ยกเลิกแล้ว', 'รายการนี้ถูกยกเลิก');
        }

        if (TransactionListStatus::hasCompleted($transaction)) {
            return $this->state(self::STATE_FINISHED, 'เสร็จสิ้นแล้ว', 'งานเก็บขนเสร็จสมบูรณ์แล้ว');
        }

        if (TransactionListStatus::hasHospitalCheckedOut($transaction)) {
            return $this->state(self::STATE_FINISHED, 'ออกจากโรงพยาบาลแล้ว', 'ปิดการแสดงตำแหน่งรถแล้ว');
        }

        if (TransactionListStatus::hasCheckedIn($transaction)) {
            $hasMobile = $this->mobilePosition($transaction) !== null;

            return $this->state(
                self::STATE_ARRIVED,
                'ถึงโรงพยาบาลแล้ว',
                $hasMobile
                    ? 'แสดงตำแหน่งจากมือถือพนักงาน (หลังเช็คอิน)'
                    : 'รอพิกัดจากมือถือพนักงาน',
                canOpenMap: $hasMobile,
            );
        }

        if (empty($transaction->departure_started_at)) {
            $hasTest = $this->testPosition() !== null;

            return $this->state(
                self::STATE_PENDING,
                'รอทีมออกเดินทาง',
                $hasTest
                    ? 'แสดงตำแหน่งตัวอย่างจากการตั้งค่าทดสอบบนแผนที่'
                    : 'เมื่อมีงานและตั้งพิกัดทดสอบในระบบ จะแสดงบนแผนที่',
                canOpenMap: $hasTest,
            );
        }

        $phase = TransactionListStatus::resolveOperationalPhase($transaction);
        $hasMap = $this->resolveMapPosition($transaction)['source'] !== self::POSITION_NONE;

        return [
            'state' => self::STATE_LIVE,
            'label' => $phase['label'],
            'message' => 'กำลังดำเนินการเก็บขน',
            'can_open_map' => $hasMap,
            'can_poll' => true,
            'badge_class' => 'bg-sky-100 text-sky-900',
        ];
    }

    public function destinationHospitalId(object $transaction): int
    {
        $next = (int) ($transaction->next_hospital_id ?? 0);
        if ($next > 0) {
            return $next;
        }

        return (int) ($transaction->hospital_id ?? 0);
    }

    /**
     * @return array{lat: ?float, lng: ?float, source: string, updated_at: ?string}
     */
    public function testPosition(): ?array
    {
        $settings = app(ChannelSettingsService::class);
        $lat = GeoDistance::parseCoordinate($settings->get('line', 'web_test_driver_lat'));
        $lng = GeoDistance::parseCoordinate($settings->get('line', 'web_test_driver_lng'));

        if ($lat === null || $lng === null) {
            $lat = GeoDistance::parseCoordinate(config('line.web_test.driver_lat'));
            $lng = GeoDistance::parseCoordinate(config('line.web_test.driver_lng'));
        }

        if ($lat === null || $lng === null) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
            'source' => self::POSITION_TEST,
            'updated_at' => null,
        ];
    }

    /**
     * @return array{lat: ?float, lng: ?float, source: string, updated_at: ?string}
     */
    private function mobilePosition(object $transaction): ?array
    {
        $lat = GeoDistance::parseCoordinate($transaction->driver_last_lat ?? null);
        $lng = GeoDistance::parseCoordinate($transaction->driver_last_lng ?? null);

        if ($lat === null || $lng === null) {
            return null;
        }

        $updatedAt = $transaction->driver_location_at ?? null;

        return [
            'lat' => $lat,
            'lng' => $lng,
            'source' => self::POSITION_MOBILE,
            'updated_at' => $updatedAt ? Carbon::parse($updatedAt)->toIso8601String() : null,
        ];
    }

    /**
     * @return array{lat: ?float, lng: ?float, source: string, updated_at: ?string}
     */
    private function emptyPosition(): array
    {
        return [
            'lat' => null,
            'lng' => null,
            'source' => self::POSITION_NONE,
            'updated_at' => null,
        ];
    }

    private function findActiveDepartureToHospital(int $hospitalId): ?Transaction
    {
        return $this->findActiveDepartures()
            ->first(fn (Transaction $t) => $this->destinationHospitalId($t) === $hospitalId
                && ! TransactionListStatus::hasCheckedIn($t));
    }

    private function findActiveDepartureElsewhere(int $hospitalId): ?Transaction
    {
        return $this->findActiveDepartures()
            ->first(fn (Transaction $t) => $this->destinationHospitalId($t) !== $hospitalId
                && ! TransactionListStatus::hasCheckedIn($t));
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
                'departure_started_at',
                'checked_in_at',
                'driver_last_lat',
                'driver_last_lng',
                'driver_location_at',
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
            default => 'bg-gray-100 text-gray-600',
        };

        return [
            'state' => $state,
            'label' => $label,
            'message' => $message,
            'can_open_map' => $canOpenMap,
            'can_poll' => true,
            'badge_class' => $badge,
        ];
    }

    /**
     * @param  Collection<int, array{transaction: Transaction, tracking: array<string, mixed>}>  $candidates
     */
    private function hasWaitingJobForHospital(Collection $candidates): bool
    {
        return $candidates->contains(fn (array $row) => in_array(
            $row['tracking']['state'] ?? '',
            [self::STATE_PENDING, self::STATE_LIVE, self::STATE_ARRIVED],
            true,
        ));
    }

    /**
     * @param  array<string, mixed>  $tracking
     */
    private function sortKey(array $tracking): int
    {
        return match ($tracking['state'] ?? '') {
            self::STATE_LIVE => 0,
            self::STATE_PENDING => 1,
            self::STATE_ARRIVED => 2,
            default => 3,
        };
    }
}
