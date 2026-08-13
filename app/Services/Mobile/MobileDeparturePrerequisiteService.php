<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * เงื่อนไขก่อนกด「เดินทาง」— สแกนเข้างาน / รถ / อุปกรณ์ / ถังขึ้นรถ (ตั้งค่าได้)
 */
class MobileDeparturePrerequisiteService
{
    public function __construct(
        private readonly MobileRemoteConfigService $mobileConfig,
        private readonly MobileCheckinGateService $checkinGate,
        private readonly MobileEndDayCheckoutService $endDayCheckout,
    ) {}

    /**
     * @return array{
     *     employee: bool,
     *     car: bool,
     *     equipment: bool,
     *     tank_on_truck: bool
     * }
     */
    public function requirementFlags(?int $driverUserId = null): array
    {
        return [
            'employee' => $this->mobileConfig->requireEmployeeBeforeDeparture(),
            'car' => $this->mobileConfig->requireCarBeforeDeparture(),
            'equipment' => $this->mobileConfig->requireEquipmentBeforeDeparture(),
            'tank_on_truck' => $this->mobileConfig->requireTankOnTruckBeforeDepartureForDriver($driverUserId),
        ];
    }

    /**
     * @return array{
     *     requirements: array{employee: bool, car: bool, equipment: bool, tank_on_truck: bool},
     *     can_depart: bool,
     *     missing: list<array{code: string, label: string}>
     * }
     */
    public function statusForDriver(int $driverUserId): array
    {
        $requirements = $this->requirementFlags($driverUserId);
        $missing = $this->missingForDriver($driverUserId, $requirements);

        return [
            'requirements' => $requirements,
            'can_depart' => $missing === [],
            'missing' => $missing,
        ];
    }

    public function canDriverDepart(int $driverUserId): bool
    {
        return $this->statusForDriver($driverUserId)['can_depart'];
    }

    public function blockMessageForDriver(int $driverUserId): ?string
    {
        $missing = $this->statusForDriver($driverUserId)['missing'];
        if ($missing === []) {
            return null;
        }

        $labels = array_map(fn (array $row) => $row['label'], $missing);

        return 'ยังสแกนไม่ครบก่อนเดินทาง — โปรด'.implode(' · ', $labels);
    }

    /**
     * @param  array{employee: bool, car: bool, equipment: bool, tank_on_truck: bool}  $requirements
     * @return list<array{code: string, label: string}>
     */
    private function missingForDriver(int $driverUserId, array $requirements): array
    {
        if ($driverUserId < 1) {
            return [['code' => 'login', 'label' => 'เข้าสู่ระบบ']];
        }

        $missing = [];

        if ($requirements['employee']) {
            $gate = $this->checkinGate->evaluateForUser($driverUserId);
            if ($gate['needs_checkin']) {
                $missing[] = ['code' => 'employee', 'label' => 'สแกนบัตรพนักงาน (หน้าเช็คอินเตรียมงาน)'];
            }
        }

        $pending = $this->endDayCheckout->pendingShiftEntities($driverUserId);
        $carId = $this->pendingCarId($pending);

        if ($requirements['car'] && $carId < 1) {
            $missing[] = ['code' => 'car', 'label' => 'สแกนรถ (หน้าเช็คอินเตรียมงาน)'];
        }

        if ($requirements['equipment'] && ! $this->pendingHasType($pending, 'other')) {
            $missing[] = ['code' => 'equipment', 'label' => 'สแกนอุปกรณ์ที่นำไป (หน้าเช็คอินเตรียมงาน)'];
        }

        if ($requirements['tank_on_truck'] && ! $this->hasTankOnTruckForDeparture($driverUserId, $carId)) {
            $missing[] = ['code' => 'tank_on_truck', 'label' => 'สแกนถังขึ้นรถ (หน้าเช็คอินเตรียมงาน)'];
        }

        return $missing;
    }

    /**
     * @param  Collection<int, array{checkin_type: string, user_id: int, name: string, factory_id: ?int, note: ?string}>  $pending
     */
    private function pendingHasType(Collection $pending, string $type): bool
    {
        return $pending->contains(
            fn (array $row) => ($row['checkin_type'] ?? '') === $type
        );
    }

    /**
     * @param  Collection<int, array{checkin_type: string, user_id: int, name: string, factory_id: ?int, note: ?string}>  $pending
     */
    private function pendingCarId(Collection $pending): int
    {
        $car = $pending->first(
            fn (array $row) => ($row['checkin_type'] ?? '') === 'car'
        );

        return (int) ($car['user_id'] ?? 0);
    }

    /**
     * ถังขึ้นรถที่หน้าเตรียมงานนับได้ = สแกนวันนี้โดยคนขับ หรือถังที่ยังอยู่บนรถคันที่เช็คอิน
     * (tn_id = -1 ตอนเช็คอินเตรียมงาน — รวมถังค้างที่หน้าเตรียมงานแสดงว่าสแกนแล้ว)
     */
    private function hasTankOnTruckForDeparture(int $driverUserId, int $carId): bool
    {
        if (! SchemaCache::hasTable('tb_tank_no_scan')) {
            return false;
        }

        return DB::table('tb_tank_no_scan')
            ->where('inactive', 0)
            ->where('dt_group', 'car')
            ->where(function ($query) use ($driverUserId, $carId) {
                $query->where(function ($today) use ($driverUserId) {
                    $today->whereDate('created_at', now()->toDateString());
                    if (SchemaCache::hasColumn('tb_tank_no_scan', 'update_by')) {
                        $today->where('update_by', $driverUserId);
                    }
                });
                if ($carId > 0) {
                    $query->orWhere(function ($onCar) use ($carId) {
                        $onCar->where('group_id', $carId)
                            ->where('tn_id', -1);
                    });
                }
            })
            ->exists();
    }
}
