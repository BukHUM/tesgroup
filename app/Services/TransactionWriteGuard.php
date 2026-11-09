<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Car;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Models\TransferLoad;
use App\Models\User;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class TransactionWriteGuard
{
    public function syncHospitalCollectionScheduleStrictFromForm(Request $request, Hospital $hospital): void
    {
        if ($hospital->collection_schedule_strict || ! $request->boolean('collection_schedule_strict')) {
            return;
        }

        $hospital->update([
            'collection_schedule_strict' => true,
            'update_by' => auth()->id(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function transactionPayloadFromRequest(Request $request): array
    {
        $payload = [
            'ref_no' => null,
            'hospital_id' => $request->hospital_id,
            'route_parent_zone_id' => $request->route_parent_zone_id,
            'factory_id' => $request->filled('factory_id') ? $request->factory_id : null,
            'driver_id' => $request->driver_id,
            'car_id' => Car::resolveTransactionCarId($request->input('car_id')),
            'waste_type_id' => $request->waste_type_id,
            'note' => $request->note,
            'created_by' => auth()->id(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
        ];

        if (SchemaCache::hasColumn('tb_transaction', 'allow_portal_defer')) {
            $allowDefer = $request->boolean('allow_portal_defer');
            $payload['allow_portal_defer'] = $allowDefer ? 1 : 0;
            if ($allowDefer) {
                $payload['allow_portal_defer_by'] = auth()->id();
                $payload['allow_portal_defer_at'] = now();
            } else {
                $payload['allow_portal_defer_by'] = null;
                $payload['allow_portal_defer_at'] = null;
            }
        }

        if (SchemaCache::hasColumn('tb_transaction', 'delivery_mode')) {
            $mode = (string) $request->input('delivery_mode', 'direct');
            $payload['delivery_mode'] = $mode === 'via_transfer' ? 'via_transfer' : 'direct';
            $payload['transfer_factory_id'] = $mode === 'via_transfer' && $request->filled('transfer_factory_id')
                ? (int) $request->transfer_factory_id
                : null;
            // โหมดพักศูนย์ไม่ได้เลือกโรงกำจัดปลายทางตอนเก็บขน — ปลายทางมาจากเที่ยวส่งต่อเท่านั้น
            if ($mode === 'via_transfer') {
                $payload['factory_id'] = null;
            }
        }

        if (Transaction::hasTripNoColumn()) {
            $payload['trip_no'] = Transaction::normalizeTripNo(
                $request->input('trip_no', Transaction::TRIP_NO_MIN)
            );
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function transactionUpdatePayloadFromRequest(Request $request, ?Transaction $existing = null): array
    {
        $payload = array_merge($this->transactionPayloadFromRequest($request), [
            'doc_date' => $request->doc_date,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
        ]);

        unset($payload['ref_no'], $payload['created_by']);

        // รายการที่เที่ยวส่งต่อกำหนดปลายทางแล้ว ไม่ให้หน้าแก้รายการเก็บขนเขียนทับหรือล้าง
        if (($payload['delivery_mode'] ?? null) === 'via_transfer') {
            if ($existing !== null && $this->destinationOwnedByShipment($existing)) {
                unset($payload['factory_id']);
            } else {
                $payload['factory_id'] = null;
            }
        }

        return $payload;
    }

    /** เที่ยวส่งต่อที่ยังไม่ยกเลิกเป็นเจ้าของโรงกำจัดปลายทางของรายการนี้ */
    private function destinationOwnedByShipment(Transaction $transaction): bool
    {
        if (! SchemaCache::hasTable('tb_transfer_load')) {
            return false;
        }

        return TransferLoad::query()
            ->where('transaction_id', $transaction->id)
            ->where('inactive', 0)
            ->whereNotNull('transfer_shipment_id')
            ->whereHas('shipment', fn ($query) => $query->where('inactive', 0)->where('status', '!=', 'cancelled'))
            ->exists();
    }

    /**
     * โหลดสายงาน + รพ. ครั้งเดียว แล้วตรวจโรงกำจัด (ข้ามข้อที่ id = 0)
     *
     * $allowAnyFactory = โหมดพักศูนย์ขนถ่าย (via_transfer): โรงกำจัดปลายทางเลือกได้ทุกโรง
     * ไม่จำกัดสายงาน/ภูมิภาค เพราะเจ้าหน้าที่ส่งต่อหลายที่หลายภาค (ศูนย์พักยังตรวจตามสายงานตามเดิม)
     */
    public function assertRouteHospitalAndFactory(int $routeParentZoneId, int $hospitalId, int $factoryId, bool $allowAnyFactory = false): void
    {
        $route = ParentZone::query()->active()->with('hospitalTypes')->find($routeParentZoneId);
        if (! $route || ! $route->isRoute()) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค) ไม่ใช่เฉพาะภูมิภาค',
            ]);
        }

        if ($hospitalId < 1) {
            return;
        }

        $hospital = Hospital::query()->active()->find($hospitalId);
        if (! $hospital) {
            return;
        }
        if (! $route->matchesHospital($hospital)) {
            throw ValidationException::withMessages([
                'hospital_id' => $route->isAllRegionsRoute()
                    ? 'โรงพยาบาลที่เลือกไม่อยู่ในประเภทที่สายงานนี้รองรับ'
                    : 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานหรือภูมิภาคของสายนี้',
            ]);
        }

        if ($factoryId < 1) {
            return;
        }

        if (! Factory::query()->active()->whereKey($factoryId)->exists()) {
            return;
        }

        if ($allowAnyFactory) {
            return;
        }

        $contractFactoryIds = $this->linkedFactoryIdsForHospital($hospitalId);
        $service = app(TransactionFactorySelectionService::class);

        if (! $service->factoryIsAllowed($route, $hospital, $contractFactoryIds, $factoryId)) {
            throw ValidationException::withMessages([
                'factory_id' => 'โรงกำจัดที่เลือกไม่อยู่ในรายการที่อนุญาตสำหรับโรงพยาบาลและสายงานนี้',
            ]);
        }
    }

    public function assertDistinctWorkerSlots(Request $request): void
    {
        $seen = [];
        foreach ([1, 2, 3, 4, 5] as $workerSlot) {
            $workerId = (int) $request->input('worker_id'.$workerSlot, 0);
            if ($workerId < 1) {
                continue;
            }
            if (isset($seen[$workerId])) {
                throw ValidationException::withMessages([
                    'worker_id'.$workerSlot => 'พนักงานเก็บขนต่อช่องต้องไม่ซ้ำกัน',
                ]);
            }
            $seen[$workerId] = $workerSlot;
        }
    }

    public function assertDailyCrewConsistency(Request $request, ?int $excludeTransactionId = null): void
    {
        $driverId = (int) $request->input('driver_id', 0);
        $docDateRaw = $request->input('doc_date');
        if ($driverId <= 0 || ! $docDateRaw) {
            return;
        }

        $docDate = Carbon::parse($docDateRaw)->toDateString();
        $tripNo = Transaction::normalizeTripNo($request->input('trip_no', Transaction::TRIP_NO_MIN));
        $service = app(TransactionDailyCrewService::class);
        $crew = $service->resolve($driverId, $docDate, $excludeTransactionId, $tripNo);
        $submittedWorkers = $service->submittedWorkerIdsFromRequest($request);
        $carId = (int) $request->input('car_id', 0);

        if ($crew !== null) {
            if (! $service->workersMatch($crew['workers'], $submittedWorkers)) {
                throw ValidationException::withMessages([
                    'worker_id1' => 'ชุดพนักงานเก็บขนต้องตรงกับรายการแรกของเที่ยวที่ '.$tripNo.' (รายการ #'.$crew['source_transaction_id'].')',
                ]);
            }

            $lockedCarId = $crew['car_id'];
            if ($lockedCarId !== null && $lockedCarId > 0 && $carId !== $lockedCarId) {
                throw ValidationException::withMessages([
                    'car_id' => 'รถต้องตรงกับรายการแรกของเที่ยวที่ '.$tripNo.' ('.($crew['car_no'] ?? $lockedCarId).')',
                ]);
            }
        } elseif ($carId > 0) {
            $blocked = $service->carIdsBlockedForDate($docDate, $excludeTransactionId, $driverId);
            if (in_array($carId, $blocked, true)) {
                throw ValidationException::withMessages([
                    'car_id' => 'รถคันนี้ถูกใช้งานโดยคนขับอื่นในวันนี้แล้ว',
                ]);
            }
        }
    }

    /**
     * @param  list<string>  $docDates
     */
    public function assertHospitalAvailableForDates(int $hospitalId, array $docDates, ?int $excludeTransactionId = null): void
    {
        if ($hospitalId <= 0 || $docDates === []) {
            return;
        }

        $service = app(TransactionDailyHospitalBlockService::class);

        foreach ($docDates as $docDate) {
            if (! is_string($docDate) || trim($docDate) === '') {
                continue;
            }
            if ($service->hospitalHasActiveJobOnDate($hospitalId, $docDate, $excludeTransactionId)) {
                throw ValidationException::withMessages([
                    'hospital_id' => 'โรงพยาบาลนี้มีรายการเก็บขนในวันที่ '.Carbon::parse($docDate)->format('d/m/Y').' แล้ว',
                ]);
            }
        }
    }

    /**
     * @param  list<array{doc_date: string}>  $occurrences
     */
    public function assertUniquePersonnelPerDateInBatch(array $occurrences): void
    {
        $dates = array_column($occurrences, 'doc_date');
        if (count($dates) !== count(array_unique($dates))) {
            throw ValidationException::withMessages([
                'doc_date' => 'ไม่สามารถสร้างหลายรายการในวันเดียวกันพร้อมกันได้ — แยกบันทึกทีละรายการ',
            ]);
        }
    }

    /**
     * @param  list<string>  $docDates
     * @param  list<int>  $excludeTransactionIds
     */
    public function assertPersonnelAvailableForDates(
        Request $request,
        array $docDates,
        array $excludeTransactionIds = [],
    ): void {
        $driverId = (int) $request->input('driver_id', 0);
        $workerIds = [];
        foreach ([1, 2, 3, 4, 5] as $slot) {
            $workerId = (int) $request->input('worker_id'.$slot, 0);
            if ($workerId > 0) {
                $workerIds[] = $workerId;
            }
        }

        $userIds = array_values(array_unique(array_filter([$driverId, ...$workerIds], fn (int $id) => $id > 0)));
        if ($userIds === []) {
            return;
        }

        $names = User::query()
            ->whereIn('id', $userIds)
            ->get(['id', 'full_name', 'uname'])
            ->keyBy('id');

        $service = app(TransactionDailyPersonnelBlockService::class);
        $uniqueDates = array_values(array_unique(array_filter(
            $docDates,
            fn ($d) => is_string($d) && trim($d) !== '',
        )));

        foreach ($uniqueDates as $docDate) {
            foreach ($userIds as $userId) {
                $conflict = $service->findConflict($userId, $docDate, $excludeTransactionIds);
                if ($conflict === null) {
                    continue;
                }

                if ($service->isReusableOnSameCrew($conflict, $driverId, $userId)) {
                    continue;
                }

                $user = $names->get($userId);
                $displayName = trim((string) ($user?->full_name ?: $user?->uname ?: $userId));
                $dateLabel = Carbon::parse($docDate)->format('d/m/Y');
                $field = $userId === $driverId ? 'driver_id' : 'worker_id1';
                foreach ([1, 2, 3, 4, 5] as $slot) {
                    if ((int) $request->input('worker_id'.$slot, 0) === $userId) {
                        $field = 'worker_id'.$slot;
                        break;
                    }
                }

                throw ValidationException::withMessages([
                    $field => "{$displayName} ถูกมอบหมายแล้วในรายการ {$conflict['ref_display']} วันที่ {$dateLabel} ({$conflict['role_label']})",
                ]);
            }
        }
    }

    public function assertPersonnelOnRequestRoute(Request $request): void
    {
        $fields = ['driver_id' => (int) $request->input('driver_id', 0)];
        foreach ([1, 2, 3, 4, 5] as $workerSlot) {
            $workerId = (int) $request->input('worker_id'.$workerSlot, 0);
            if ($workerId > 0) {
                $fields['worker_id'.$workerSlot] = $workerId;
            }
        }

        $this->assertPersonnelMatchesRouteBatch((int) $request->route_parent_zone_id, $fields);
    }

    /**
     * @param  array<string, int>  $fieldToUserId
     */
    public function assertPersonnelMatchesRouteBatch(int $routeParentZoneId, array $fieldToUserId): void
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $fieldToUserId),
            fn (int $id) => $id > 0,
        )));
        if ($ids === []) {
            return;
        }

        $users = User::query()
            ->active()
            ->with(['workRoutes:id'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        foreach ($fieldToUserId as $field => $userId) {
            $userId = (int) $userId;
            if ($userId < 1) {
                continue;
            }
            $user = $users->get($userId);
            if (! $user) {
                continue;
            }
            $routeIds = $user->workRouteIds();
            if ($routeIds === []) {
                throw ValidationException::withMessages([
                    $field => 'บุคลากรที่เลือกยังไม่ได้ผูกสายงาน',
                ]);
            }
            if (! in_array($routeParentZoneId, $routeIds, true)) {
                throw ValidationException::withMessages([
                    $field => 'บุคลากรที่เลือกไม่ได้อยู่ในสายงานนี้',
                ]);
            }
        }
    }

    public function assertCarMatchesRoute(int $routeParentZoneId, int $carId): void
    {
        $car = Car::query()->active()->find($carId);
        if (! $car) {
            return;
        }
        $routeIds = $car->workRouteIds();
        if ($routeIds === []) {
            throw ValidationException::withMessages([
                'car_id' => 'รถคันที่เลือกยังไม่ได้ผูกสายงาน',
            ]);
        }
        if (! in_array($routeParentZoneId, $routeIds, true)) {
            throw ValidationException::withMessages([
                'car_id' => 'รถคันที่เลือกไม่ได้อยู่ในสายงานนี้',
            ]);
        }
    }

    /**
     * @return array<int, list<int>>
     */
    public function factoryIdsLinkedToHospitals(): array
    {
        $service = app(HospitalFactoryMappingService::class);
        $linked = $service->contractFactoryIdsByHospital();
        foreach ($service->defaultFactoryIdsByHospital() as $hospitalId => $factoryIds) {
            $linked[$hospitalId] = $factoryIds;
        }

        return $linked;
    }

    /**
     * @return list<int>
     */
    public function linkedFactoryIdsForHospital(int $hospitalId): array
    {
        return $this->factoryIdsLinkedToHospitals()[$hospitalId] ?? [];
    }
}
