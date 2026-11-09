<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Enums\TransferShipmentStatus;
use App\Models\TransferShipment;
use App\Models\User;
use App\Support\FactoryVisitStatus;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

/**
 * ข้อมูลเสริมสำหรับการ์ด "งานถัดไป" บนหน้าแรกแอป — ส่งไปพร้อม gethomecollectionstats
 * เพื่อไม่ให้หน้าแรกต้องเรียก API เพิ่ม (shipments / end-day-status)
 */
final class MobileHomeNextActionSummary
{
    public function __construct(
        private readonly MobileEndDayCheckoutService $endDay,
    ) {}

    /**
     * @param  array{total: int, in_progress: int, remaining: int}  $buckets
     * @return array{active_transfer_shipment: ?array<string, mixed>, end_day_pending_equipment: ?int}
     */
    public function forUser(User $user, array $buckets): array
    {
        return [
            'active_transfer_shipment' => $this->activeShipmentForDriver((int) $user->id),
            // นับเฉพาะตอนงานวันนี้ครบแล้ว (ตอนเดียวที่การ์ดแสดง) — ไม่ query ทุกครั้ง
            'end_day_pending_equipment' => $this->todayWorkDone($buckets)
                ? (int) $this->endDay->statusForDriver((int) $user->id)['pending_equipment_count']
                : null,
        ];
    }

    /**
     * @param  array{total: int, in_progress: int, remaining: int}  $buckets
     */
    private function todayWorkDone(array $buckets): bool
    {
        return $buckets['total'] > 0 && $buckets['in_progress'] === 0 && $buckets['remaining'] === 0;
    }

    /**
     * เที่ยวส่งต่อที่ยังไม่ปิดของคนขับ — ที่ออกเดินทางแล้วมาก่อนเที่ยวร่าง
     *
     * @return array<string, mixed>|null
     */
    private function activeShipmentForDriver(int $userId): ?array
    {
        if ($userId < 1 || ! SchemaCache::hasTable('tb_transfer_shipment')) {
            return null;
        }

        $doneStatuses = FactoryVisitStatus::driverWeighCompleteStatuses();

        $shipment = TransferShipment::query()
            ->active()
            ->where('driver_id', $userId)
            ->whereIn('status', [
                TransferShipmentStatus::Draft->value,
                TransferShipmentStatus::Departed->value,
                TransferShipmentStatus::Arrived->value,
            ])
            // คนขับชั่งทั้งคันครบแล้ว = งานคนขับจบ รอโรงอนุมัติ — ไม่ยกมาเป็นงานค้างหน้าแรก
            ->where(function ($query) use ($doneStatuses): void {
                $query->whereNull('factory_visit_id')
                    ->orWhereDoesntHave('factoryVisit', function ($visit) use ($doneStatuses): void {
                        $visit->where(function ($weighDone) use ($doneStatuses): void {
                            $weighDone->whereNotNull('tare_weight_kg')
                                ->orWhereIn('status', $doneStatuses);
                        });
                    });
            })
            ->with(['headCar:id,car_no', 'trailerCar:id,car_no', 'destinationFactory:id,shot_name,full_name'])
            ->withCount(['loads as items_count' => fn ($query) => $query
                ->active()
                ->select(DB::raw('COUNT(DISTINCT transaction_id)'))])
            ->orderByRaw("CASE status WHEN 'arrived' THEN 0 WHEN 'departed' THEN 1 ELSE 2 END")
            ->orderByDesc('shipment_date')
            ->orderByDesc('id')
            ->first();

        if ($shipment === null) {
            return null;
        }

        return [
            'shipment_id' => (int) $shipment->id,
            'trip_label' => $shipment->trip_label,
            'status' => $shipment->status->value,
            'status_label' => $shipment->status->label(),
            'destination' => $shipment->destinationFactory?->shot_name ?: $shipment->destinationFactory?->full_name,
            'head_car_no' => $shipment->headCar?->car_no,
            'trailer_car_no' => $shipment->trailerCar?->car_no,
            'items_count' => (int) $shipment->items_count,
            'manifest_total_kg' => $shipment->manifest_total_kg !== null ? (float) $shipment->manifest_total_kg : null,
        ];
    }
}
