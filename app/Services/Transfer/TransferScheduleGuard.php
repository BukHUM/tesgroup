<?php

declare(strict_types=1);

namespace App\Services\Transfer;

use App\Models\Transaction;
use App\Models\TransferShipment;
use App\Services\TransactionDailyPersonnelBlockService;
use App\Support\ThaiDate;
use App\Support\TransactionRefNo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * คนขับ หัวรถ และพ่วงใช้ซ้ำในวันส่งต่อไม่ได้ ทั้งเที่ยวส่งต่อที่ยังไม่ยกเลิกและรายการเก็บขน
 */
final class TransferScheduleGuard
{
    public function __construct(
        private readonly TransactionDailyPersonnelBlockService $personnel,
    ) {}

    /**
     * @return array{field: string, message: string}|null
     */
    public function conflict(
        string $date,
        ?int $driverId,
        ?int $headCarId,
        ?int $trailerCarId,
        ?int $exceptShipmentId = null,
    ): ?array {
        $date = Carbon::parse($date)->toDateString();
        $dateLabel = ThaiDate::short($date);

        if ($driverId) {
            $shipment = $this->shipmentsOn($date, $exceptShipmentId)
                ->where('driver_id', $driverId)
                ->first(['id', 'trip_label']);
            if ($shipment) {
                return [
                    'field' => 'driver_id',
                    'message' => "คนขับคนนี้มีคิวส่งต่อในวันที่ {$dateLabel} แล้ว ({$shipment->trip_label})",
                ];
            }

            $collection = $this->personnel->findConflict($driverId, $date);
            if ($collection !== null) {
                return [
                    'field' => 'driver_id',
                    'message' => "คนขับคนนี้มีคิวเก็บขนในวันที่ {$dateLabel} แล้ว ({$collection['ref_display']})",
                ];
            }
        }

        foreach (['head_car_id' => [$headCarId, 'ทะเบียนหัวรถ'], 'trailer_car_id' => [$trailerCarId, 'พ่วง']] as $field => [$carId, $label]) {
            if (! $carId) {
                continue;
            }

            $shipment = $this->shipmentsOn($date, $exceptShipmentId)
                ->where(fn (Builder $query) => $query->where('head_car_id', $carId)->orWhere('trailer_car_id', $carId))
                ->first(['id', 'trip_label']);
            if ($shipment) {
                return [
                    'field' => $field,
                    'message' => "{$label}คันนี้มีคิวส่งต่อในวันที่ {$dateLabel} แล้ว ({$shipment->trip_label})",
                ];
            }

            $collection = Transaction::query()
                ->where('inactive', 0)
                ->whereDate('doc_date', $date)
                ->where('car_id', $carId)
                ->first(['id', 'ref_no']);
            if ($collection) {
                $ref = TransactionRefNo::display($collection->ref_no, (int) $collection->id);

                return [
                    'field' => $field,
                    'message' => "{$label}คันนี้มีคิวเก็บขนในวันที่ {$dateLabel} แล้ว ({$ref})",
                ];
            }
        }

        return null;
    }

    /**
     * รหัสคนขับและรถที่ไม่ว่างในวันนั้น สำหรับกรองรายการในฟอร์ม
     *
     * @return array{driver_ids: list<int>, car_ids: list<int>}
     */
    public function occupied(string $date, ?int $exceptShipmentId = null): array
    {
        $date = Carbon::parse($date)->toDateString();
        $driverIds = array_keys($this->personnel->assignmentMapOnDate($date));
        $carIds = Transaction::query()
            ->where('inactive', 0)
            ->whereDate('doc_date', $date)
            ->whereNotNull('car_id')
            ->pluck('car_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($this->shipmentsOn($date, $exceptShipmentId)->get(['driver_id', 'head_car_id', 'trailer_car_id']) as $shipment) {
            if ($shipment->driver_id) {
                $driverIds[] = (int) $shipment->driver_id;
            }
            if ($shipment->head_car_id) {
                $carIds[] = (int) $shipment->head_car_id;
            }
            if ($shipment->trailer_car_id) {
                $carIds[] = (int) $shipment->trailer_car_id;
            }
        }

        $positive = fn (int $id) => $id > 0;

        return [
            'driver_ids' => array_values(array_unique(array_filter($driverIds, $positive))),
            'car_ids' => array_values(array_unique(array_filter($carIds, $positive))),
        ];
    }

    /** @return Builder<TransferShipment> */
    private function shipmentsOn(string $date, ?int $exceptShipmentId): Builder
    {
        return TransferShipment::query()
            ->active()
            ->whereDate('shipment_date', $date)
            ->where('status', '!=', 'cancelled')
            ->when($exceptShipmentId, fn (Builder $query) => $query->where('id', '!=', $exceptShipmentId));
    }
}
