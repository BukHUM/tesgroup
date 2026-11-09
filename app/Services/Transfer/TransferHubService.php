<?php

declare(strict_types=1);

namespace App\Services\Transfer;

use App\Enums\TransferShipmentStatus;
use App\Enums\VehicleKind;
use App\Models\Car;
use App\Models\Factory;
use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Models\TransferLoad;
use App\Models\TransferShipment;
use App\Models\TransferShipmentItem;
use App\Models\User;
use App\Services\TransactionCollectionStatusService;
use App\Support\FactoryRouteScope;
use App\Support\FactoryVisitStatus;
use App\Support\TransferShipmentRefNo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class TransferHubService
{
    public function __construct(
        private readonly TransactionCollectionStatusService $collectionStatus,
        private readonly TransferScheduleGuard $schedule,
    ) {}

    /**
     * Manifest kg จากรายละเอียดถัง (ถ้าไม่มีใช้ 0)
     */
    public function manifestWeightKg(Transaction $transaction): float
    {
        $transaction->loadMissing('details');

        return round((float) $transaction->details->where('inactive', 0)->sum('waste_weight'), 2);
    }

    public function loadedWeightKg(Transaction $transaction): float
    {
        return round((float) TransferLoad::query()
            ->active()
            ->where('transaction_id', $transaction->id)
            ->sum('weight_kg'), 2);
    }

    public function remainingManifestKg(Transaction $transaction): float
    {
        return round(max(0, $this->manifestWeightKg($transaction) - $this->loadedWeightKg($transaction)), 2);
    }

    /**
     * @return array{ok: bool, message: string, transaction?: Transaction}
     */
    public function receiveAtHub(Transaction $transaction, int $actorId, ?int $transferFactoryId = null): array
    {
        if ($transaction->inactive) {
            return ['ok' => false, 'message' => 'รายการไม่พร้อมใช้งาน'];
        }

        if (! $transaction->isViaTransfer()) {
            return ['ok' => false, 'message' => 'รายการนี้ไม่ได้ตั้งโหมดพักที่ศูนย์ขนถ่าย'];
        }

        if ($transaction->completed_at) {
            return ['ok' => false, 'message' => 'รายการรับมอบที่ปลายทางแล้ว'];
        }

        if ($transaction->hub_received_at) {
            return [
                'ok' => true,
                'message' => 'จบขาเก็บที่ศูนย์พักแล้วก่อนหน้า',
                'transaction' => $transaction,
            ];
        }

        if ($scopeError = $this->actorRouteScopeError([$transaction], $actorId)) {
            return ['ok' => false, 'message' => $scopeError];
        }

        if (! $transaction->hospital_checked_out_at) {
            return ['ok' => false, 'message' => 'กรุณาเช็คเอาท์จากโรงพยาบาลก่อนจบขาเก็บที่ศูนย์พัก'];
        }

        $hubId = $transferFactoryId ?: (int) $transaction->transfer_factory_id;
        if ($hubId < 1) {
            return ['ok' => false, 'message' => 'ไม่พบศูนย์พักของรายการ'];
        }

        // ศูนย์พัก = โรงกำจัดในลิสต์เดียวกัน (เลือกจากฟอร์มตามสายงาน/ภูมิภาค) — ไม่บังคับธงเฉพาะศูนย์พัก
        $hub = Factory::query()->active()->find($hubId);
        if (! $hub) {
            return ['ok' => false, 'message' => 'ไม่พบศูนย์พักที่เลือก'];
        }

        $transaction->transfer_factory_id = $hubId;
        $transaction->hub_received_at = now();
        $transaction->update_by = $actorId;
        $transaction->save();

        return [
            'ok' => true,
            'message' => 'จบขาเก็บที่ศูนย์พักแล้ว — รายการเข้าคิวรอส่งต่อ',
            'transaction' => $transaction->fresh(),
        ];
    }

    /**
     * @return array{ok: bool, message: string, load?: TransferLoad}
     */
    public function createLoad(
        Transaction $transaction,
        int $loadedOntoCarId,
        float $weightKg,
        int $actorId,
        UploadedFile|string|null $photo = null,
    ): array {
        if (! $transaction->isViaTransfer() || ! $transaction->hub_received_at) {
            return ['ok' => false, 'message' => 'รายการยังไม่จบขาเก็บที่ศูนย์พัก'];
        }

        if ($transaction->completed_at) {
            return ['ok' => false, 'message' => 'รายการเสร็จสิ้นแล้ว'];
        }

        if ($scopeError = $this->actorRouteScopeError([$transaction], $actorId)) {
            return ['ok' => false, 'message' => $scopeError];
        }

        if ($weightKg <= 0) {
            return ['ok' => false, 'message' => 'น้ำหนักต้องมากกว่า 0'];
        }

        $remaining = $this->remainingManifestKg($transaction);
        $manifest = $this->manifestWeightKg($transaction);
        if ($manifest <= 0) {
            // ยังไม่มี dtl — อนุญาตบันทึก แต่ไม่ให้เกินถ้ามีแล้ว
            $remaining = $weightKg;
        } elseif ($weightKg - $remaining > 0.009) {
            return ['ok' => false, 'message' => 'น้ำหนักเกิน Manifest ที่เหลือ (เหลือ '.$remaining.' กก.)'];
        }

        $car = Car::query()->active()->find($loadedOntoCarId);
        if (! $car) {
            return ['ok' => false, 'message' => 'ไม่พบทะเบียนรถที่รับของ'];
        }

        // string = path ที่เก็บไว้แล้ว (ส่งต่อหลายรายการใช้รูปเดียวร่วมกัน)
        $photoPath = $photo instanceof UploadedFile ? $photo->store('transfer-loads', 'local') : $photo;

        $load = TransferLoad::query()->create([
            'transaction_id' => $transaction->id,
            'loaded_onto_car_id' => $car->id,
            'weight_kg' => round($weightKg, 2),
            'loaded_at' => now(),
            'loaded_by' => $actorId,
            'transfer_factory_id' => (int) $transaction->transfer_factory_id,
            'photo_path' => $photoPath,
            'inactive' => 0,
        ]);

        return ['ok' => true, 'message' => 'บันทึกถ่ายขึ้นทบ. แล้ว', 'load' => $load];
    }

    /**
     * ส่งต่อจบในครั้งเดียวจากหน้า "รอขึ้นรถ": ถ่ายขึ้นพ่วง/หัว + เข้าเที่ยวส่งต่อทันที
     * - ถ้าเปลี่ยนศูนย์พักในฟอร์ม ให้แก้ในรายการเก็บขน (transaction) ให้ตรงกัน
     * - ถ้ามีเที่ยวร่างของพ่วงคันเดียวกันที่ศูนย์เดียวกันอยู่แล้ว ให้รวมเข้าเที่ยวนั้น
     *   ไม่งั้นสร้างเที่ยวใหม่ (สร้างเที่ยวจะตั้งโรงกำจัดปลายทางให้รายการถ้ายังว่าง)
     *
     * @param  array{transfer_factory_id: int, head_car_id: int|null, trailer_car_id: int|null, driver_id: int|null, destination_factory_id: int|null, weight_kg: float}  $data
     * @return array{ok: bool, message: string, shipment?: TransferShipment, load?: TransferLoad, joined_existing?: bool}
     */
    public function forwardTransaction(
        Transaction $transaction,
        array $data,
        int $actorId,
        UploadedFile|string|null $photo = null,
    ): array {
        if (! $transaction->isViaTransfer() || ! $transaction->hub_received_at) {
            return ['ok' => false, 'message' => 'รายการยังไม่จบขาเก็บที่ศูนย์พัก'];
        }

        if ($transaction->completed_at) {
            return ['ok' => false, 'message' => 'รายการเสร็จสิ้นแล้ว'];
        }

        $hubId = (int) ($data['transfer_factory_id'] ?? 0);
        $headCarId = ! empty($data['head_car_id']) ? (int) $data['head_car_id'] : null;
        $trailerCarId = ! empty($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null;
        $loadedOntoCarId = $trailerCarId ?: $headCarId;

        if ($hubId <= 0) {
            return ['ok' => false, 'message' => 'กรุณาเลือกศูนย์พัก'];
        }

        if (! Factory::query()->active()->whereKey($hubId)->exists()) {
            return ['ok' => false, 'message' => 'ศูนย์พักไม่ถูกต้อง'];
        }

        // ศูนย์พักเปลี่ยนจากที่เลือกไว้ตอนสร้างรายการเก็บขน → อัปเดตต้นทางให้ตรงกัน
        if ((int) $transaction->transfer_factory_id !== $hubId) {
            $transaction->transfer_factory_id = $hubId;
            $transaction->update_by = $actorId;
            $transaction->save();
        }

        // รายการที่ถ่ายขึ้นแล้วแต่ยังไม่ได้ผูกเที่ยว (ข้อมูลจากขั้นตอนเก่า): ใช้รายการเดิม ไม่สร้างซ้ำ
        $pendingLoads = $transaction->transferLoads()
            ->active()
            ->unassigned()
            ->with('loadedOntoCar')
            ->orderBy('id')
            ->get();
        if ($pendingLoads->isNotEmpty()) {
            $trailerCarId = $trailerCarId ?: (int) $pendingLoads->first()->loaded_onto_car_id;

            return $this->attachLoadsToShipment(
                $pendingLoads->all(),
                $hubId,
                ! empty($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
                $headCarId,
                $trailerCarId,
                ! empty($data['driver_id']) ? (int) $data['driver_id'] : null,
                $actorId,
            );
        }

        if (! $loadedOntoCarId) {
            return ['ok' => false, 'message' => 'กรุณาเลือกพ่วง/หัวรถที่จะถ่ายขึ้น'];
        }

        $loadResult = $this->createLoad(
            $transaction,
            $loadedOntoCarId,
            (float) ($data['weight_kg'] ?? 0),
            $actorId,
            $photo,
        );
        if (! ($loadResult['ok'] ?? false)) {
            return $loadResult;
        }
        $load = $loadResult['load'];

        return $this->attachLoadsToShipment(
            [$load],
            $hubId,
            ! empty($data['destination_factory_id']) ? (int) $data['destination_factory_id'] : null,
            $headCarId,
            $trailerCarId,
            ! empty($data['driver_id']) ? (int) $data['driver_id'] : null,
            $actorId,
        );
    }

    /**
     * ส่งต่อหลายรายการพร้อมกัน — รถ/คนขับ/ปลายทางชุดเดียว ทุกรายการเข้าเที่ยวเดียวกัน
     * (รายการแรกเปิดเที่ยว รายการถัดไปรวมเข้าด้วยกฎรวมเที่ยวร่างเดิม)
     * แต่ละรายการเป็นหน่วยอิสระ: รายการที่ไม่ผ่านถูก rollback เฉพาะของมัน รายการที่ผ่านยังคงอยู่
     * ไม่ย้ายศูนย์พัก — รายการที่ศูนย์พักไม่ตรงกับ $data['transfer_factory_id'] ถือว่าไม่ผ่าน
     *
     * @param  iterable<Transaction>  $transactions
     * @param  array<int, float|string|null>  $weights  transaction id => กก. ที่ถ่ายขึ้น (ไม่ใช้กับรายการที่ถ่ายขึ้นรถไว้แล้ว)
     * @param  array{transfer_factory_id: int, head_car_id: int|null, trailer_car_id: int|null, driver_id: int|null, destination_factory_id: int|null}  $data
     * @return array{results: list<array{transaction_id: int, ref_no: string, ok: bool, message: string, shipment_id: int|null, trip_label: string|null}>, ok_count: int, fail_count: int}
     */
    public function forwardTransactions(
        iterable $transactions,
        array $weights,
        array $data,
        int $actorId,
        ?UploadedFile $photo = null,
    ): array {
        $transactions = collect($transactions)->values();
        $hubId = (int) ($data['transfer_factory_id'] ?? 0);
        $carId = ! empty($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : (! empty($data['head_car_id']) ? (int) $data['head_car_id'] : null);

        $photoPath = null;
        if ($photo !== null) {
            $photoPath = $photo->store('transfer-loads', 'local');
        }

        $results = [];
        foreach ($transactions as $transaction) {
            $results[] = $this->forwardOneOfBatch($transaction, $weights, $data, $hubId, $carId, $actorId, $photoPath);
        }

        // ไม่มีรายการไหนใช้รูป (ผ่านไม่ได้ หรือใช้โหลดที่ถ่ายขึ้นไว้เดิม) → ไม่เก็บไฟล์ค้าง
        if ($photoPath !== null && ! TransferLoad::query()->where('photo_path', $photoPath)->exists()) {
            Storage::disk('local')->delete($photoPath);
        }

        $okCount = count(array_filter($results, fn (array $r) => $r['ok']));

        return ['results' => $results, 'ok_count' => $okCount, 'fail_count' => count($results) - $okCount];
    }

    /**
     * @param  array<int, float|string|null>  $weights
     * @param  array<string, mixed>  $data
     * @return array{transaction_id: int, ref_no: string, ok: bool, message: string, shipment_id: int|null, trip_label: string|null}
     */
    private function forwardOneOfBatch(
        Transaction $transaction,
        array $weights,
        array $data,
        int $hubId,
        ?int $carId,
        int $actorId,
        ?string $photoPath,
    ): array {
        $fail = fn (string $message): array => [
            'transaction_id' => (int) $transaction->id,
            'ref_no' => (string) $transaction->ref_no,
            'ok' => false,
            'message' => $message,
            'shipment_id' => null,
            'trip_label' => null,
        ];

        if ((int) $transaction->transfer_factory_id !== $hubId) {
            return $fail('ศูนย์พักของรายการนี้ไม่ตรงกับที่เลือก — เที่ยวหนึ่งส่งได้จากศูนย์พักเดียว');
        }

        // รายการที่ถ่ายขึ้นรถคันอื่นไว้แล้ว ห้ามเปลี่ยนรถเงียบ ๆ
        $pendingCarId = $transaction->transferLoads()->active()->unassigned()->orderBy('id')->value('loaded_onto_car_id');
        if ($pendingCarId !== null && $carId !== null && (int) $pendingCarId !== $carId) {
            $plate = Car::query()->whereKey($pendingCarId)->value('car_no') ?? $pendingCarId;

            return $fail('รายการนี้ถ่ายขึ้นรถ '.$plate.' ไว้แล้ว — ไม่ตรงกับรถที่เลือก');
        }

        DB::beginTransaction();
        try {
            $result = $this->forwardTransaction(
                $transaction,
                $data + ['weight_kg' => (float) ($weights[$transaction->id] ?? 0)],
                $actorId,
                $photoPath,
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return $fail('บันทึกไม่สำเร็จ ลองอีกครั้ง');
        }

        if (! ($result['ok'] ?? false)) {
            DB::rollBack();

            return $fail((string) ($result['message'] ?? 'บันทึกไม่สำเร็จ'));
        }
        DB::commit();

        return [
            'transaction_id' => (int) $transaction->id,
            'ref_no' => (string) $transaction->ref_no,
            'ok' => true,
            'message' => (string) $result['message'],
            'shipment_id' => isset($result['shipment']) ? (int) $result['shipment']->id : null,
            'trip_label' => isset($result['shipment']) ? (string) $result['shipment']->trip_label : null,
        ];
    }

    /**
     * ผูกรายการถ่ายขึ้นเข้าเที่ยวส่งต่อ: รวมเข้าเที่ยวร่างของพ่วงคันเดียวกันที่ศูนย์เดียวกันถ้ามี
     * ไม่งั้นสร้างเที่ยวใหม่จากรายการเหล่านี้
     *
     * @param  list<TransferLoad>  $loads
     * @return array{ok: bool, message: string, shipment?: TransferShipment, load?: TransferLoad, joined_existing?: bool}
     */
    private function attachLoadsToShipment(
        array $loads,
        int $hubId,
        ?int $destinationFactoryId,
        ?int $headCarId,
        ?int $trailerCarId,
        ?int $driverId,
        int $actorId,
    ): array {
        $existing = $this->findMergeableDraft($hubId, $trailerCarId, $headCarId);

        if ($existing) {
            $date = optional($existing->shipment_date)->toDateString() ?: now()->toDateString();
            $conflict = $this->schedule->conflict(
                $date,
                ($driverId && ! $existing->driver_id) ? $driverId : null,
                ($headCarId && ! $existing->head_car_id) ? $headCarId : null,
                null,
                (int) $existing->id,
            );
            if ($conflict !== null) {
                return ['ok' => false, 'message' => $conflict['message']];
            }

            DB::transaction(function () use ($existing, $loads, $destinationFactoryId, $headCarId, $driverId, $actorId) {
                foreach ($loads as $load) {
                    TransferShipmentItem::query()->create([
                        'transfer_shipment_id' => $existing->id,
                        'transfer_load_id' => $load->id,
                        'weight_kg_snapshot' => $load->weight_kg,
                    ]);
                    $load->transfer_shipment_id = $existing->id;
                    $load->save();
                }

                if ($headCarId && ! $existing->head_car_id) {
                    $existing->head_car_id = $headCarId;
                }
                if ($driverId && ! $existing->driver_id) {
                    $existing->driver_id = $driverId;
                }
                if ($destinationFactoryId && ! $existing->destination_factory_id) {
                    $existing->destination_factory_id = $destinationFactoryId;
                }
                $existing->update_by = $actorId;
                $existing->save();
                $this->recalcShipmentManifest($existing);
            });

            $destinationId = (int) ($existing->fresh()->destination_factory_id ?? 0);
            if ($destinationId > 0) {
                $this->syncDestinationOnTransactions($existing, $destinationId);
            }

            return [
                'ok' => true,
                'message' => 'ส่งต่อแล้ว — รวมเข้าเที่ยว '.$existing->trip_label.' ที่เปิดอยู่',
                'shipment' => $existing,
                'load' => $loads[0] ?? null,
                'joined_existing' => true,
            ];
        }

        $shipmentResult = $this->createShipment(
            array_map(fn (TransferLoad $load) => (int) $load->id, $loads),
            $hubId,
            $destinationFactoryId,
            $headCarId,
            $trailerCarId,
            $driverId,
            null,
            $actorId,
        );
        if (! ($shipmentResult['ok'] ?? false)) {
            return $shipmentResult;
        }

        return [
            'ok' => true,
            'message' => 'ส่งต่อแล้ว — สร้างเที่ยว '.$shipmentResult['shipment']->trip_label,
            'shipment' => $shipmentResult['shipment'],
            'load' => $loads[0] ?? null,
            'joined_existing' => false,
        ];
    }

    /**
     * เที่ยวร่างที่รับรายการส่งต่อเพิ่มได้ (ยังไม่ออกเดินทาง) — ใหม่สุดก่อน
     * ใช้ทั้งตอนบันทึกและพรีวิวใน modal ส่งต่อ ให้เงื่อนไขตรงกันเสมอ
     *
     * @return Builder<TransferShipment>
     */
    public function mergeableDraftsQuery(): Builder
    {
        return TransferShipment::query()
            ->where('status', TransferShipmentStatus::Draft->value)
            ->orderByDesc('id');
    }

    /** พ่วงคันเดียวกัน (หรือหัวรถเดียวกันเมื่อไม่มีพ่วง) ที่ศูนย์พักเดียวกัน */
    public function findMergeableDraft(int $hubId, ?int $trailerCarId, ?int $headCarId): ?TransferShipment
    {
        return $this->mergeableDraftsQuery()
            ->where('transfer_factory_id', $hubId)
            ->when(
                $trailerCarId,
                fn ($q) => $q->where('trailer_car_id', $trailerCarId),
                fn ($q) => $q->where('head_car_id', $headCarId)->whereNull('trailer_car_id'),
            )
            ->first();
    }

    /** คำนวณน้ำหนัก Manifest หัว/พ่วงของเที่ยวใหม่จากรายการที่ถ่ายขึ้นทั้งหมด */
    private function recalcShipmentManifest(TransferShipment $shipment): void
    {
        $loads = $shipment->loads()->with('loadedOntoCar')->get();
        $head = 0.0;
        $trailer = 0.0;
        foreach ($loads as $load) {
            $kind = VehicleKind::tryFromValue($load->loadedOntoCar?->vehicle_kind) ?? VehicleKind::Truck;
            if ($kind->countsAsHead()) {
                $head += (float) $load->weight_kg;
            } else {
                $trailer += (float) $load->weight_kg;
            }
        }
        $shipment->manifest_head_kg = round($head, 2);
        $shipment->manifest_trailer_kg = round($trailer, 2);
        $shipment->manifest_total_kg = round($head + $trailer, 2);
        $shipment->save();
    }

    /**
     * @param  list<int>  $loadIds
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function createShipment(
        array $loadIds,
        int $transferFactoryId,
        ?int $destinationFactoryId,
        ?int $headCarId,
        ?int $trailerCarId,
        ?int $driverId,
        ?int $routeParentZoneId,
        int $actorId,
        ?string $tripLabel = null,
        ?string $note = null,
    ): array {
        $loads = TransferLoad::query()
            ->active()
            ->unassigned()
            ->whereIn('id', $loadIds)
            ->where('transfer_factory_id', $transferFactoryId)
            ->with(['transaction', 'loadedOntoCar'])
            ->get();

        if ($loads->count() !== count(array_unique($loadIds)) || $loads->isEmpty()) {
            return ['ok' => false, 'message' => 'รายการขึ้นทบ. ไม่ครบหรือถูกผูกเที่ยวแล้ว'];
        }

        $hub = Factory::query()->active()->find($transferFactoryId);
        if (! $hub) {
            return ['ok' => false, 'message' => 'ศูนย์พักไม่ถูกต้อง'];
        }

        $scopeError = $this->actorRouteScopeError(
            $loads->map(fn (TransferLoad $load) => $load->transaction)->filter()->values()->all(),
            $actorId,
        );
        if ($scopeError !== null) {
            return ['ok' => false, 'message' => $scopeError];
        }

        if ($destinationFactoryId) {
            $dest = Factory::query()->active()->find($destinationFactoryId);
            if (! $dest || $dest->can_dispose === false) {
                return ['ok' => false, 'message' => 'โรงกำจัดปลายทางไม่ถูกต้อง'];
            }
            $crewError = $this->scopedCrewError($dest, $driverId, $headCarId, $trailerCarId);
            if ($crewError !== null) {
                return ['ok' => false, 'message' => $crewError];
            }
        }

        $scheduleError = $this->schedule->conflict(now()->toDateString(), $driverId, $headCarId, $trailerCarId);
        if ($scheduleError !== null) {
            return ['ok' => false, 'message' => $scheduleError['message']];
        }

        return DB::transaction(function () use (
            $loads,
            $transferFactoryId,
            $destinationFactoryId,
            $headCarId,
            $trailerCarId,
            $driverId,
            $routeParentZoneId,
            $actorId,
            $tripLabel,
            $note,
        ) {
            $manifestHead = 0.0;
            $manifestTrailer = 0.0;
            foreach ($loads as $load) {
                $kind = VehicleKind::tryFromValue($load->loadedOntoCar?->vehicle_kind) ?? VehicleKind::Truck;
                if ($kind->countsAsHead()) {
                    $manifestHead += (float) $load->weight_kg;
                } else {
                    $manifestTrailer += (float) $load->weight_kg;
                }
            }
            $manifestTotal = round($manifestHead + $manifestTrailer, 2);

            $label = $tripLabel ?: $this->nextRefNo();

            $shipment = TransferShipment::query()->create([
                'trip_label' => $label,
                'shipment_date' => now()->toDateString(),
                'transfer_factory_id' => $transferFactoryId,
                'destination_factory_id' => $destinationFactoryId,
                'head_car_id' => $headCarId,
                'trailer_car_id' => $trailerCarId,
                'driver_id' => $driverId,
                'route_parent_zone_id' => $routeParentZoneId,
                'manifest_head_kg' => round($manifestHead, 2),
                'manifest_trailer_kg' => round($manifestTrailer, 2),
                'manifest_total_kg' => $manifestTotal,
                'status' => TransferShipmentStatus::Draft,
                'note' => $note,
                'created_by' => $actorId,
                'update_by' => $actorId,
                'inactive' => 0,
            ]);

            foreach ($loads as $load) {
                TransferShipmentItem::query()->create([
                    'transfer_shipment_id' => $shipment->id,
                    'transfer_load_id' => $load->id,
                    'weight_kg_snapshot' => $load->weight_kg,
                ]);
                $load->transfer_shipment_id = $shipment->id;
                $load->save();

                $tx = $load->transaction;
                if ($tx && $destinationFactoryId) {
                    $tx->factory_id = $destinationFactoryId;
                    $tx->save();
                }
            }

            return [
                'ok' => true,
                'message' => 'สร้างเที่ยวส่งต่อ '.$label.' แล้ว',
                'shipment' => $shipment->fresh(['loads', 'headCar', 'trailerCar', 'destinationFactory']),
            ];
        });
    }

    /**
     * สร้างรายการส่งต่อจากหน้า "เพิ่มรายการส่งต่อ" ในครั้งเดียว: เลือกโรงกำจัดปลายทาง
     * คนขับ หัวรถ/พ่วง และรายการที่รอส่งต่อหลายรายการ — ศูนย์พักไม่ต้องเลือก
     * เพราะรายการที่รอส่งต่ออยู่ที่ศูนย์พักตามที่ตั้งไว้ตั้งแต่รายการเก็บขนแล้ว
     * (หนึ่งรายการส่งต่อออกเดินทางจากศูนย์พักเดียว รายการที่เลือกจึงต้องอยู่ศูนย์เดียวกัน)
     *
     * @param  array{destination_factory_id?: mixed, driver_id?: mixed, head_car_id?: mixed, trailer_car_id?: mixed, shipment_date?: ?string, note?: ?string, transaction_ids?: mixed}  $data
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function createShipmentWithItems(array $data, int $actorId): array
    {
        $destinationId = (int) ($data['destination_factory_id'] ?? 0);
        $driverId = (int) ($data['driver_id'] ?? 0);
        $headCarId = ! empty($data['head_car_id']) ? (int) $data['head_car_id'] : null;
        $trailerCarId = ! empty($data['trailer_car_id']) ? (int) $data['trailer_car_id'] : null;
        $transactionIds = array_values(array_unique(array_map('intval', (array) ($data['transaction_ids'] ?? []))));

        if ($destinationId <= 0) {
            return ['ok' => false, 'message' => 'กรุณาเลือกโรงกำจัดปลายทาง'];
        }
        $destination = Factory::query()->active()->with('regions')->find($destinationId);
        if (! $destination || $destination->can_dispose === false) {
            return ['ok' => false, 'message' => 'โรงกำจัดปลายทางไม่ถูกต้อง'];
        }

        if ($driverId <= 0) {
            return ['ok' => false, 'message' => 'กรุณาเลือกคนขับรถ (เจ้าหน้าที่ขนส่ง)'];
        }
        $driver = User::query()->active()->with('workRoutes:id')->find($driverId);
        if (! $driver) {
            return ['ok' => false, 'message' => 'ไม่พบคนขับรถที่เลือก'];
        }

        // ข้อมูลที่ต้องครบก่อนออกเดินทางต้องครบตั้งแต่ตอนสร้าง — ไม่ปล่อยรายการที่ออกเดินทางไม่ได้ไปถึงคนขับ
        if (isset(TransferShipment::departureBlockersFor($destinationId, $headCarId, $trailerCarId, $driverId)['cars'])) {
            return ['ok' => false, 'message' => 'กรุณาเลือกทั้งทะเบียนหัวรถและพ่วงที่จะขนไปปลายทาง'];
        }

        $cars = [];
        foreach (['ทะเบียนหัวรถ' => $headCarId, 'พ่วง' => $trailerCarId] as $label => $carId) {
            if (! $carId) {
                continue;
            }
            $car = Car::query()->active()->excludingSentinel()->with('parentZones:id')->find($carId);
            if (! $car) {
                return ['ok' => false, 'message' => 'ไม่พบ'.$label.'ที่เลือก'];
            }
            $cars[$label] = $car;
        }

        if ($crewError = $this->crewRouteScopeError($destination, $driver, $cars)) {
            return ['ok' => false, 'message' => $crewError];
        }

        $scheduleError = $this->schedule->conflict(
            ! empty($data['shipment_date']) ? (string) $data['shipment_date'] : now()->toDateString(),
            $driverId,
            $headCarId,
            $trailerCarId,
        );
        if ($scheduleError !== null) {
            return ['ok' => false, 'message' => $scheduleError['message']];
        }

        if ($transactionIds === []) {
            return ['ok' => false, 'message' => 'กรุณาเลือกรายการที่ต้องการส่งต่อ'];
        }

        $transactions = Transaction::query()
            ->whereIn('id', $transactionIds)
            ->where('inactive', 0)
            ->where('delivery_mode', 'via_transfer')
            ->whereNotNull('hub_received_at')
            ->whereNull('completed_at')
            ->get(['id', 'transfer_factory_id']);
        if ($transactions->count() !== count($transactionIds)) {
            return ['ok' => false, 'message' => 'บางรายการไม่อยู่ในคิวรอส่งต่อแล้ว'];
        }

        $hubIds = $transactions->pluck('transfer_factory_id')->map(fn ($id) => (int) $id)->unique()->values();
        if ($hubIds->count() !== 1 || $hubIds->first() <= 0) {
            return ['ok' => false, 'message' => 'รายการที่เลือกอยู่คนละศูนย์พัก — หนึ่งรายการส่งต่อออกเดินทางจากศูนย์พักเดียว กรุณาเลือกรายการจากศูนย์พักเดียวกัน'];
        }
        $hubId = (int) $hubIds->first();

        try {
            return DB::transaction(function () use ($data, $actorId, $destinationId, $driverId, $headCarId, $trailerCarId, $transactionIds, $hubId) {
                $label = $this->nextRefNo();
                $shipment = TransferShipment::query()->create([
                    'trip_label' => $label,
                    'shipment_date' => ! empty($data['shipment_date']) ? $data['shipment_date'] : now()->toDateString(),
                    'transfer_factory_id' => $hubId,
                    'destination_factory_id' => $destinationId,
                    'head_car_id' => $headCarId,
                    'trailer_car_id' => $trailerCarId,
                    'driver_id' => $driverId,
                    'manifest_head_kg' => 0,
                    'manifest_trailer_kg' => 0,
                    'manifest_total_kg' => 0,
                    'status' => TransferShipmentStatus::Draft,
                    'note' => $data['note'] ?? null,
                    'created_by' => $actorId,
                    'update_by' => $actorId,
                    'inactive' => 0,
                ]);

                $result = $this->attachBacklogTransactions(
                    $shipment,
                    $transactionIds,
                    $actorId,
                    (int) ($trailerCarId ?: $headCarId),
                );
                if (! ($result['ok'] ?? false)) {
                    throw new \RuntimeException($result['message']);
                }

                return [
                    'ok' => true,
                    'message' => 'สร้างรายการส่งต่อ '.$label.' แล้ว',
                    'shipment' => $shipment->fresh(),
                ];
            });
        } catch (\RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * เพิ่มรายการเก็บขนจากคิวรอขึ้นรถหลายรายการเข้าเที่ยวร่างในครั้งเดียว
     * รายการที่ยังไม่มีโหลด จะถ่ายขึ้นพ่วง (หรือหัวรถถ้าไม่เลือกพ่วง) ตามน้ำหนัก Manifest คงเหลือ
     *
     * @param  list<int>  $transactionIds
     * @return array{ok: bool, message: string, shipment?: TransferShipment, added?: int}
     */
    public function addBacklogTransactionsToShipment(TransferShipment $shipment, array $transactionIds, int $actorId): array
    {
        if ($shipment->status !== TransferShipmentStatus::Draft) {
            return ['ok' => false, 'message' => 'เพิ่มรายการได้เฉพาะรายการส่งต่อที่ยังเป็นร่าง'];
        }

        $transactionIds = array_values(array_unique(array_map('intval', $transactionIds)));
        if ($transactionIds === []) {
            return ['ok' => false, 'message' => 'กรุณาเลือกรายการที่ต้องการเพิ่ม'];
        }

        $loadedOntoCarId = (int) ($shipment->trailer_car_id ?: $shipment->head_car_id ?: 0);

        return DB::transaction(fn () => $this->attachBacklogTransactions($shipment, $transactionIds, $actorId, $loadedOntoCarId));
    }

    /**
     * ผูกรายการรอขึ้นรถของศูนย์พักเดียวกับเที่ยวเข้าเที่ยว (ผู้เรียกต้องอยู่ใน transaction แล้ว)
     *
     * @param  list<int>  $transactionIds
     * @return array{ok: bool, message: string, shipment?: TransferShipment, added?: int}
     */
    private function attachBacklogTransactions(TransferShipment $shipment, array $transactionIds, int $actorId, int $loadedOntoCarId): array
    {
        $transactions = Transaction::query()
            ->whereIn('id', $transactionIds)
            ->where('inactive', 0)
            ->where('delivery_mode', 'via_transfer')
            ->whereNotNull('hub_received_at')
            ->whereNull('completed_at')
            ->where('transfer_factory_id', (int) $shipment->transfer_factory_id)
            ->with(['transferLoads' => fn ($query) => $query->active()->unassigned()->orderBy('id')])
            ->get();

        if ($transactions->count() !== count($transactionIds)) {
            return ['ok' => false, 'message' => 'บางรายการไม่อยู่ในคิวรอขึ้นรถของศูนย์พักนี้แล้ว'];
        }

        // เจ้าหน้าที่เพิ่มรายการได้เฉพาะสายงานของตัวเอง (Super Admin เห็น/ทำได้ทุกสายตามกฎเดิม)
        $scopeError = $this->actorRouteScopeError($transactions->all(), $actorId);
        if ($scopeError !== null) {
            return ['ok' => false, 'message' => $scopeError];
        }

        $added = 0;
        foreach ($transactions as $tx) {
            $pendingLoads = $tx->transferLoads;
            if ($pendingLoads->isEmpty()) {
                if ($loadedOntoCarId <= 0) {
                    return ['ok' => false, 'message' => 'กรุณาเลือกพ่วงหรือหัวรถก่อนเพิ่มรายการ'];
                }

                $remainingKg = $this->remainingManifestKg($tx);
                if ($remainingKg <= 0) {
                    return ['ok' => false, 'message' => 'รายการ '.$tx->ref_no.' ไม่มีน้ำหนัก Manifest คงเหลือให้ถ่ายขึ้นรถ'];
                }

                $pendingLoads = collect([TransferLoad::query()->create([
                    'transaction_id' => (int) $tx->id,
                    'loaded_onto_car_id' => $loadedOntoCarId,
                    'weight_kg' => $remainingKg,
                    'loaded_at' => now(),
                    'loaded_by' => $actorId,
                    'transfer_factory_id' => (int) $shipment->transfer_factory_id,
                    'inactive' => 0,
                ])]);
            }

            foreach ($pendingLoads as $load) {
                TransferShipmentItem::query()->create([
                    'transfer_shipment_id' => $shipment->id,
                    'transfer_load_id' => $load->id,
                    'weight_kg_snapshot' => $load->weight_kg,
                ]);
                $load->transfer_shipment_id = $shipment->id;
                $load->save();
            }

            if ($shipment->destination_factory_id) {
                $tx->factory_id = (int) $shipment->destination_factory_id;
                $tx->save();
            }
            $added++;
        }

        $shipment->update_by = $actorId;
        $shipment->save();
        $this->recalcShipmentManifest($shipment->fresh());

        return [
            'ok' => true,
            'message' => 'เพิ่ม '.$added.' รายการเข้า '.$shipment->trip_label.' แล้ว',
            'shipment' => $shipment->fresh(),
            'added' => $added,
        ];
    }

    /**
     * กฎการมองเห็นตามสายงานแบบเดียวกับหน้ารายการเก็บขน: Admin / System Admin ทำได้ทุกสาย
     * ผู้ใช้ที่ยังไม่ถูกผูกสายงานไม่จำกัดเพิ่ม ส่วนผู้ใช้ที่ผูกสายงานแล้วแตะรายการนอกสายไม่ได้
     *
     * @param  list<Transaction>  $transactions
     */
    private function actorRouteScopeError(array $transactions, int $actorId): ?string
    {
        $actor = User::query()->with(['workRoutes:id', 'activeRoles'])->find($actorId);
        if (! $actor || $actor->isAdmin()) {
            return null;
        }

        $routeIds = $actor->workRouteIds();
        if ($routeIds === []) {
            return null;
        }

        foreach ($transactions as $tx) {
            if (! in_array((int) $tx->route_parent_zone_id, $routeIds, true)) {
                return 'บางรายการไม่ได้อยู่ในสายงานของคุณ — เลือกได้เฉพาะรายการในสายงานที่ดูแลเท่านั้น';
            }
        }

        return null;
    }

    /**
     * คนขับและรถต้องผูกสายงานในภูมิภาคเดียวกับโรงกำจัดปลายทาง (ใช้ร่วมกันทุกทางที่บันทึกเที่ยว)
     *
     * @param  array<string, Car>  $cars  ป้ายชื่อช่อง => รถที่เลือก
     */
    private function crewRouteScopeError(Factory $destination, ?User $driver, array $cars): ?string
    {
        $routeIds = FactoryRouteScope::routeIdsForFactory($destination);
        if ($driver !== null && ! FactoryRouteScope::userMatches($routeIds, $driver)) {
            return 'คนขับรถที่เลือกไม่ได้ผูกสายงานในภูมิภาคของโรงกำจัดปลายทางนี้';
        }

        foreach ($cars as $label => $car) {
            if (! FactoryRouteScope::carMatches($routeIds, $car)) {
                return $label.'ที่เลือกไม่ได้ผูกสายงานในภูมิภาคของโรงกำจัดปลายทางนี้';
            }
        }

        return null;
    }

    /** โหลดคนขับ/รถจาก id (0 หรือ null = ไม่ได้เลือก) แล้วตรวจภูมิภาคกับปลายทาง */
    private function scopedCrewError(Factory $destination, ?int $driverId, ?int $headCarId, ?int $trailerCarId): ?string
    {
        $driver = $driverId ? User::query()->active()->with('workRoutes:id')->find($driverId) : null;

        $cars = [];
        foreach (['ทะเบียนหัวรถ' => $headCarId, 'พ่วง' => $trailerCarId] as $label => $carId) {
            if (! $carId) {
                continue;
            }
            $car = Car::query()->active()->excludingSentinel()->with('parentZones:id')->find($carId);
            if ($car) {
                $cars[$label] = $car;
            }
        }

        return $this->crewRouteScopeError($destination, $driver, $cars);
    }

    /** รหัสรายการเที่ยวถัดไปรูปแบบเดียวกับรายการเก็บขน: TS-yymmddxxxx (ลำดับรายวัน) */
    public function nextRefNo(): string
    {
        $date = now();
        $prefix = TransferShipmentRefNo::datePrefix($date);
        $max = 0;

        $labels = TransferShipment::query()
            ->active()
            ->where('trip_label', 'like', $prefix.'%')
            ->pluck('trip_label');

        foreach ($labels as $label) {
            $max = max($max, TransferShipmentRefNo::parseSequence((string) $label) ?? 0);
        }

        return TransferShipmentRefNo::build($date, $max + 1);
    }

    /**
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function updateShipmentMeta(
        TransferShipment $shipment,
        int $actorId,
        ?int $destinationFactoryId = null,
        ?int $headCarId = null,
        ?int $trailerCarId = null,
        ?int $driverId = null,
        ?string $note = null,
        ?string $shipmentDate = null,
    ): array {
        if ($shipment->status === TransferShipmentStatus::Completed
            || $shipment->status === TransferShipmentStatus::Cancelled) {
            return ['ok' => false, 'message' => 'เที่ยวนี้ปิดหรือยกเลิกแล้ว'];
        }

        // ตรวจทั้งชุดคนขับ/หัว/พ่วง กับปลายทางที่จะมีผลหลังบันทึก (ทั้งฝั่งเว็บและมือถือ)
        if ($destinationFactoryId !== null || $driverId !== null || $headCarId !== null || $trailerCarId !== null) {
            $effectiveDestination = Factory::query()->active()->with('regions')
                ->find($destinationFactoryId ?? $shipment->destination_factory_id);
            if ($effectiveDestination && $effectiveDestination->can_dispose !== false) {
                $crewError = $this->scopedCrewError(
                    $effectiveDestination,
                    $driverId ?? $shipment->driver_id,
                    $headCarId ?? $shipment->head_car_id,
                    $trailerCarId ?? $shipment->trailer_car_id,
                );
                if ($crewError !== null) {
                    return ['ok' => false, 'message' => $crewError];
                }
            }
        }

        $effectiveDate = ($shipmentDate !== null && $shipmentDate !== '' && $shipment->status === TransferShipmentStatus::Draft)
            ? $shipmentDate
            : optional($shipment->shipment_date)->toDateString();
        if ($effectiveDate) {
            $scheduleError = $this->schedule->conflict(
                $effectiveDate,
                $driverId ?? ($shipment->driver_id ? (int) $shipment->driver_id : null),
                $headCarId ?? ($shipment->head_car_id ? (int) $shipment->head_car_id : null),
                $trailerCarId ?? ($shipment->trailer_car_id ? (int) $shipment->trailer_car_id : null),
                (int) $shipment->id,
            );
            if ($scheduleError !== null) {
                return ['ok' => false, 'message' => $scheduleError['message']];
            }
        }

        if ($shipmentDate !== null && $shipmentDate !== '') {
            if ($shipment->status !== TransferShipmentStatus::Draft) {
                return ['ok' => false, 'message' => 'เปลี่ยนวันที่ส่งต่อไม่ได้หลังออกเดินทางแล้ว'];
            }
            $shipment->shipment_date = $shipmentDate;
        }

        if ($destinationFactoryId !== null) {
            if (! $shipment->status->canChangeDestination() && $shipment->destination_factory_id
                && (int) $shipment->destination_factory_id !== $destinationFactoryId) {
                // departed ยังแก้ได้ตาม enum; arrived/completed ห้าม — handled above + arrived
                if ($shipment->status === TransferShipmentStatus::Arrived) {
                    return ['ok' => false, 'message' => 'เปลี่ยนปลายทางหลังถึงโรงแล้วไม่ได้'];
                }
            }
            $dest = Factory::query()->active()->find($destinationFactoryId);
            if (! $dest || $dest->can_dispose === false) {
                return ['ok' => false, 'message' => 'โรงกำจัดปลายทางไม่ถูกต้อง'];
            }
            $shipment->destination_factory_id = $destinationFactoryId;
            $this->syncDestinationOnTransactions($shipment, $destinationFactoryId);
        }

        if ($headCarId !== null) {
            $shipment->head_car_id = $headCarId ?: null;
        }
        if ($trailerCarId !== null) {
            $shipment->trailer_car_id = $trailerCarId ?: null;
        }
        if ($driverId !== null) {
            $shipment->driver_id = $driverId ?: null;
        }
        if ($note !== null) {
            $shipment->note = $note;
        }
        $shipment->update_by = $actorId;
        $shipment->save();

        return ['ok' => true, 'message' => 'อัปเดตเที่ยวแล้ว', 'shipment' => $shipment->fresh()];
    }

    /**
     * บันทึกการแก้ไขจากหน้ารายละเอียด: ข้อมูลเที่ยว + เพิ่มรายการจากคิวรอขึ้นรถ ในครั้งเดียว
     * ถ้าเพิ่มรายการไม่ผ่าน ข้อมูลเที่ยวที่แก้ไว้จะไม่ถูกบันทึกด้วย (ไม่ค้างครึ่งทาง)
     *
     * @param  array{destination_factory_id?: ?int, head_car_id?: ?int, trailer_car_id?: ?int, driver_id?: ?int, note?: ?string, shipment_date?: ?string}  $meta  ค่า null = ไม่เปลี่ยน, 0 = ล้างค่า (head/trailer/driver)
     * @param  list<int>  $addTransactionIds
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function saveShipmentEdit(TransferShipment $shipment, int $actorId, array $meta, array $addTransactionIds = []): array
    {
        DB::beginTransaction();
        try {
            $result = $this->updateShipmentMeta(
                $shipment,
                $actorId,
                $meta['destination_factory_id'] ?? null,
                $meta['head_car_id'] ?? null,
                $meta['trailer_car_id'] ?? null,
                $meta['driver_id'] ?? null,
                $meta['note'] ?? null,
                $meta['shipment_date'] ?? null,
            );
            if (! ($result['ok'] ?? false)) {
                DB::rollBack();

                return $result;
            }

            $edited = $shipment->fresh();
            if ($edited->status === TransferShipmentStatus::Draft && ($blockers = $edited->departureBlockers()) !== []) {
                DB::rollBack();

                return ['ok' => false, 'message' => reset($blockers).' — ยังไม่ได้บันทึกการแก้ไข'];
            }

            if ($addTransactionIds !== []) {
                $added = $this->addBacklogTransactionsToShipment($shipment, $addTransactionIds, $actorId);
                if (! ($added['ok'] ?? false)) {
                    DB::rollBack();

                    return ['ok' => false, 'message' => $added['message'].' — ยังไม่ได้บันทึกการแก้ไข'];
                }
                $result = ['ok' => true, 'message' => 'บันทึกการแก้ไขแล้ว · '.$added['message'], 'shipment' => $added['shipment'] ?? $shipment->fresh()];
            } else {
                $result['message'] = 'บันทึกการแก้ไขแล้ว';
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return ['ok' => false, 'message' => 'บันทึกไม่สำเร็จ ลองอีกครั้ง'];
        }
        DB::commit();

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function markDeparted(TransferShipment $shipment, int $actorId): array
    {
        if ($shipment->status !== TransferShipmentStatus::Draft) {
            return ['ok' => false, 'message' => 'เที่ยวไม่อยู่ในสถานะร่าง'];
        }
        $blockers = $shipment->departureBlockers();
        if ($blockers !== []) {
            return ['ok' => false, 'message' => reset($blockers)];
        }

        $shipment->status = TransferShipmentStatus::Departed;
        $shipment->departed_at = now();
        $shipment->update_by = $actorId;
        $shipment->save();

        return ['ok' => true, 'message' => 'บันทึกออกจากศูนย์พักแล้ว', 'shipment' => $shipment->fresh()];
    }

    /**
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function markArrived(TransferShipment $shipment, int $actorId): array
    {
        if ($shipment->status !== TransferShipmentStatus::Departed) {
            return ['ok' => false, 'message' => 'เที่ยวยังไม่ออกจากศูนย์พัก'];
        }

        $shipment->status = TransferShipmentStatus::Arrived;
        $shipment->arrived_at = now();
        $shipment->update_by = $actorId;
        $shipment->save();

        return ['ok' => true, 'message' => 'บันทึกถึงปลายทางแล้ว', 'shipment' => $shipment->fresh()];
    }

    /**
     * ชั่ง NON แล้วปิดเที่ยว + complete ทุกรายการ
     *
     * @return array{ok: bool, message: string, shipment?: TransferShipment}
     */
    public function completeWithNonWeights(
        TransferShipment $shipment,
        float $nonHeadKg,
        float $nonTrailerKg,
        int $actorId,
        ?string $disposedDate = null,
    ): array {
        if (! in_array($shipment->status, [TransferShipmentStatus::Departed, TransferShipmentStatus::Arrived], true)) {
            return ['ok' => false, 'message' => 'เที่ยวยังไม่พร้อมรับมอบ'];
        }

        if (! $shipment->destination_factory_id) {
            return ['ok' => false, 'message' => 'ไม่มีโรงกำจัดปลายทาง'];
        }

        if ($shipment->factory_visit_id
            && FactoryVisit::query()->whereKey((int) $shipment->factory_visit_id)->where('inactive', 0)
                ->whereIn('status', FactoryVisitStatus::openStatuses())->exists()
        ) {
            return ['ok' => false, 'message' => 'เที่ยวนี้กำลังส่งมอบผ่านรอบรับรถที่โรงกำจัด — ชั่งและอนุมัติให้เสร็จที่รายการที่โรงกำจัดแทน'];
        }

        $nonTotal = round($nonHeadKg + $nonTrailerKg, 2);
        $manifestTotal = (float) ($shipment->manifest_total_kg ?? 0);
        $diff = round($nonTotal - $manifestTotal, 2);
        $pct = $manifestTotal > 0 ? round($diff / $manifestTotal, 6) : null;

        return DB::transaction(function () use (
            $shipment,
            $nonHeadKg,
            $nonTrailerKg,
            $nonTotal,
            $diff,
            $pct,
            $actorId,
            $disposedDate,
        ) {
            $shipment->non_head_kg = round($nonHeadKg, 2);
            $shipment->non_trailer_kg = round($nonTrailerKg, 2);
            $shipment->non_total_kg = $nonTotal;
            $shipment->diff_kg = $diff;
            $shipment->diff_pct = $pct;
            $shipment->disposed_date = $disposedDate ?: now()->toDateString();
            if ($shipment->status === TransferShipmentStatus::Departed) {
                $shipment->arrived_at = $shipment->arrived_at ?? now();
            }
            $shipment->status = TransferShipmentStatus::Completed;
            $shipment->completed_at = now();
            $shipment->update_by = $actorId;
            $shipment->save();

            $txIds = $shipment->loads()->pluck('transaction_id')->unique()->filter()->all();
            $transactions = Transaction::query()->whereIn('id', $txIds)->get();
            foreach ($transactions as $tx) {
                if ($shipment->destination_factory_id) {
                    $tx->factory_id = $shipment->destination_factory_id;
                    $tx->save();
                }
                if (! $tx->hospital_checked_out_at) {
                    $tx->hospital_checked_out_at = $tx->hub_received_at ?? now();
                    $tx->save();
                }
                if (! $tx->completed_at) {
                    $this->collectionStatus->completeAtFactory($tx, $actorId, null, false, true);
                }
            }

            return [
                'ok' => true,
                'message' => 'รับมอบที่ปลายทางและปิดเที่ยวแล้ว',
                'shipment' => $shipment->fresh(),
            ];
        });
    }

    /**
     * ปิดเที่ยวหลังอนุมัติรอบรับรถที่ปลายทางครบ — รายการในเที่ยวถูกปิดโดย FactoryApprovalService แล้ว
     * น้ำหนักสุทธิ = ที่ชั่งทั้งคัน, ส่วนต่างเทียบ Manifest รวมของเที่ยว (ไม่ใช่ผลรวมรายการเต็ม เพราะบางรายการแบ่งหลายเที่ยว)
     */
    public function completeFromFactoryVisit(TransferShipment $shipment, FactoryVisit $visit, int $actorId): void
    {
        $net = round((float) ($visit->net_weight_kg ?? 0), 2);
        $manifestTotal = (float) ($shipment->manifest_total_kg ?? 0);
        $diff = round($net - $manifestTotal, 2);

        $shipment->non_total_kg = $net;
        $shipment->diff_kg = $diff;
        $shipment->diff_pct = $manifestTotal > 0 ? round($diff / $manifestTotal, 6) : null;
        $shipment->disposed_date = now()->toDateString();
        $shipment->arrived_at = $shipment->arrived_at ?? now();
        $shipment->status = TransferShipmentStatus::Completed;
        $shipment->completed_at = now();
        $shipment->update_by = $actorId;
        $shipment->save();
    }

    private function syncDestinationOnTransactions(TransferShipment $shipment, int $destinationFactoryId): void
    {
        $txIds = TransferLoad::query()
            ->where('transfer_shipment_id', $shipment->id)
            ->pluck('transaction_id')
            ->unique()
            ->all();

        if ($txIds === []) {
            return;
        }

        Transaction::query()
            ->whereIn('id', $txIds)
            ->update(['factory_id' => $destinationFactoryId]);
    }

    /**
     * ป้องกัน completeAtFactory ที่ศูนย์พักโดยตรงเมื่อ via_transfer ยังไม่ผ่าน shipment
     */
    public function assertMayCompleteAtFactory(Transaction $transaction): void
    {
        if (! $transaction->isViaTransfer()) {
            return;
        }

        if ($transaction->hub_received_at && ! $this->transactionHasCompletedShipment($transaction)) {
            throw ValidationException::withMessages([
                'factory' => 'รายการโหมดพักศูนย์ต้องปิดผ่านเที่ยวส่งต่อที่ปลายทาง ไม่ใช่รับมอบที่ศูนย์พัก',
            ]);
        }
    }

    public function transactionHasCompletedShipment(Transaction $transaction): bool
    {
        return TransferLoad::query()
            ->active()
            ->where('transaction_id', $transaction->id)
            ->whereNotNull('transfer_shipment_id')
            ->whereHas('shipment', fn ($q) => $q->where('status', TransferShipmentStatus::Completed->value))
            ->exists();
    }
}
