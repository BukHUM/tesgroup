<?php

namespace App\Services;

use App\Models\FactoryVisit;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\Mobile\MobileHospitalBuiltListCache;
use App\Services\Mobile\TransactionCustomerConfirmationService;
use App\Services\Transfer\TransferHubService;
use App\Support\TankQr;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TransactionCollectionStatusService
{
    public function __construct(
        private readonly LineCollectionNotificationService $lineNotifications,
        private readonly CollectionSurveyService $collectionSurvey,
        private readonly TransactionCustomerConfirmationService $customerConfirmation,
    ) {}

    /**
     * ถึงหน้างาน (เช็คอิน) — บันทึก checked_in_at ไม่ทับ time_in ตามแผน + แจ้ง LINE ลูกค้า
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool, data?: array}
     */
    public function checkIn(
        Transaction $transaction,
        ?float $latitude = null,
        ?float $longitude = null,
        ?string $chkAddress = null,
        ?int $updateBy = null,
    ): array {
        $transaction = $transaction->fresh();
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน', lineSent: false);
        }

        if ($transaction->completed_at) {
            return $this->fail('รายการเสร็จสิ้นแล้ว ไม่สามารถเช็คอินได้', lineSent: false);
        }

        if ($transaction->checked_in_at) {
            $lineResult = $this->lineNotifications->sendAfterHospitalCheckIn($transaction);

            return [
                'fnsuccess' => 'true',
                'message' => 'เช็คอินแล้วก่อนหน้า',
                'line_sent' => $lineResult['line_sent'] ?? false,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'checked_in_at' => $transaction->checked_in_at->toIso8601String(),
                    'status' => 'in_progress',
                ],
            ];
        }

        $docDate = Carbon::parse($transaction->doc_date)->startOfDay();
        if ($docDate->gt(now()->startOfDay())) {
            return $this->fail('ยังไม่ถึงวันเก็บขน', lineSent: false);
        }

        $now = now();
        $transaction->checked_in_at = $now;
        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }
        $transaction->save();

        $this->notifyWebCheckIn($transaction, $latitude, $longitude, $chkAddress);

        $lineResult = $this->lineNotifications->sendAfterHospitalCheckIn($transaction->fresh());

        return [
            'fnsuccess' => 'true',
            'message' => 'บันทึกเช็คอิน (ถึงหน้างาน) แล้ว',
            'line_sent' => $lineResult['line_sent'] ?? false,
            'data' => [
                'transaction_id' => $transaction->id,
                'checked_in_at' => $now->toIso8601String(),
                'status' => 'in_progress',
            ],
        ];
    }

    /**
     * เช็คเอาท์จากโรงพยาบาล — จบขาเก็บที่ รพ. ปิด track ส่งพิกัด (ยังไม่ส่ง LINE ประเมิน)
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool, data?: array}
     */
    public function checkOutHospital(
        Transaction $transaction,
        ?int $updateBy = null,
        ?array $detailRows = null,
        bool $bypassFieldRequirements = false,
    ): array {
        $transaction->loadMissing(['hospital', 'factory', 'driver', 'details']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน', lineSent: false);
        }

        if ($transaction->completed_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'รายการเสร็จสิ้นแล้ว',
                'line_sent' => false,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'status' => 'completed',
                ],
            ];
        }

        if ($transaction->hospital_checked_out_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'เช็คเอาท์จากโรงพยาบาลแล้วก่อนหน้า',
                'line_sent' => false,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'hospital_checked_out_at' => $transaction->hospital_checked_out_at->toIso8601String(),
                    'status' => 'en_route_factory',
                ],
            ];
        }

        if (! $transaction->checked_in_at) {
            return $this->fail('กรุณาเช็คอิน (ถึงหน้างาน) ก่อนเช็คเอาท์', lineSent: false);
        }

        if (! $bypassFieldRequirements && ! $this->customerConfirmation->isReadyForHospitalCheckout($transaction)) {
            return $this->fail(
                'กรุณาถ่ายรูปและให้ลูกค้ายืนยัน PIN ก่อนเช็คเอาท์',
                lineSent: false,
            );
        }

        if ($bypassFieldRequirements) {
            Log::info('Hospital checkout bypassed mobile field requirements', [
                'transaction_id' => $transaction->id,
                'update_by' => $updateBy,
                'source' => 'web_admin',
            ]);
        }

        if ($detailRows !== null && $detailRows !== []) {
            $this->syncWebCollectionDetails($transaction, $detailRows, $updateBy, recordEditHistory: true);
        }

        $now = now();
        $transaction->time_out = $now->format('H:i');
        $transaction->hospital_checked_out_at = $now;
        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }
        if (! $transaction->track_expires_at || $transaction->track_expires_at->isFuture()) {
            $transaction->track_expires_at = $now;
        }
        $this->collectionSurvey->prepareSurveyToken($transaction);
        $transaction->save();

        $driverId = (int) ($transaction->driver_id ?? 0);
        if ($driverId > 0) {
            app(MobileHospitalBuiltListCache::class)->forgetForUser($driverId);
        }
        if ($updateBy && (int) $updateBy !== $driverId) {
            app(MobileHospitalBuiltListCache::class)->forgetForUser((int) $updateBy);
        }

        $lineResult = $this->lineNotifications->sendAfterHospitalCheckOut($transaction->fresh());

        $this->notifyHospitalCheckOut($transaction);

        return [
            'fnsuccess' => 'true',
            'message' => 'บันทึกเช็คเอาท์จากโรงพยาบาลแล้ว — สถานะถัดไป: กำลังส่งไปยังศูนย์กำจัด',
            'line_sent' => $lineResult['line_sent'] ?? false,
            'data' => [
                'transaction_id' => $transaction->id,
                'time_out' => $transaction->time_out,
                'hospital_checked_out_at' => $now->toIso8601String(),
                'status' => 'en_route_factory',
            ],
        ];
    }

    /**
     * รับมอบที่ศูนย์กำจัด — เสร็จสิ้น + LINE ประเมิน
     *
     * @return array{fnsuccess: string, message: string, line_sent: bool, data?: array}
     */
    public function completeAtFactory(
        Transaction $transaction,
        ?int $updateBy = null,
        ?array $detailRows = null,
        bool $dispatchNotification = true,
        bool $fromTransferShipment = false,
    ): array {
        $transaction->loadMissing(['hospital', 'factory', 'driver', 'details']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน', lineSent: false);
        }

        if (! $fromTransferShipment
            && ($transaction->delivery_mode ?? 'direct') === 'via_transfer'
            && $transaction->hub_received_at
            && ! app(TransferHubService::class)->transactionHasCompletedShipment($transaction)
        ) {
            return $this->fail(
                'รายการโหมดพักศูนย์ต้องปิดผ่านเที่ยวส่งต่อที่ปลายทาง ไม่ใช่รับมอบที่ศูนย์พัก',
                lineSent: false,
            );
        }

        if ($transaction->completed_at) {
            return [
                'fnsuccess' => 'true',
                'message' => 'รับมอบที่ศูนย์กำจัดแล้วก่อนหน้า',
                'line_sent' => false,
                'data' => [
                    'transaction_id' => $transaction->id,
                    'completed_at' => $transaction->completed_at->toIso8601String(),
                    'status' => 'completed',
                ],
            ];
        }

        if (! $transaction->hospital_checked_out_at) {
            return $this->fail('กรุณาเช็คเอาท์จากโรงพยาบาลก่อนรับมอบที่ศูนย์กำจัด', lineSent: false);
        }

        if ($detailRows !== null && $detailRows !== []) {
            $this->syncWebCollectionGrossDetails($transaction, $detailRows, $updateBy, recordEditHistory: true);
        }

        $now = now();
        $transaction->completed_at = $now;
        if ($updateBy) {
            $transaction->update_by = $updateBy;
        }
        $transaction->save();

        if ($dispatchNotification) {
            $this->notifyWebCompleted($transaction);
        }

        return [
            'fnsuccess' => 'true',
            'message' => 'บันทึกรับมอบที่ศูนย์กำจัดแล้ว',
            'line_sent' => false,
            'data' => [
                'transaction_id' => $transaction->id,
                'completed_at' => $now->toIso8601String(),
                'status' => 'completed',
            ],
        ];
    }

    /**
     * แก้ไขน้ำหนักบรรทุก (รวมถัง) หลังรับมอบ/อนุมัติแล้ว — จากหน้ารถปฏิบัติงาน
     *
     * @param  list<array{qrcode?: ?string, gross_weight: float|string}>  $detailRows
     * @return array{fnsuccess: string, message: string}
     */
    public function updateFactoryCargoWeights(
        Transaction $transaction,
        array $detailRows,
        ?int $updateBy = null,
    ): array {
        $transaction->loadMissing(['details']);
        if ($transaction->inactive) {
            return $this->fail('รายการไม่พร้อมใช้งาน', lineSent: false);
        }

        if (! $transaction->factory_checked_in_at) {
            return $this->fail('รายการยังไม่เช็คอินที่ศูนย์กำจัด', lineSent: false);
        }

        if ($detailRows === []) {
            return $this->fail('กรุณาระบุน้ำหนักรวมถังอย่างน้อย 1 รายการ', lineSent: false);
        }

        $this->syncWebCollectionGrossDetails($transaction, $detailRows, $updateBy, recordEditHistory: false);

        if ($updateBy) {
            $transaction->update_by = $updateBy;
            $transaction->save();
        }

        return [
            'fnsuccess' => 'true',
            'message' => 'บันทึกน้ำหนักบรรทุกแล้ว',
        ];
    }

    /**
     * @deprecated ใช้ checkOutHospital — คงไว้ให้ mobile รุ่นเก่าเรียกชื่อเดิม
     */
    public function checkOut(Transaction $transaction, ?int $updateBy = null): array
    {
        return $this->checkOutHospital($transaction, $updateBy);
    }

    private function notifyWebCheckIn(
        Transaction $transaction,
        ?float $latitude,
        ?float $longitude,
        ?string $chkAddress,
    ): void {
        try {
            $transaction->loadMissing(['hospital', 'factory', 'driver']);
            $hospital = $transaction->hospital;
            $factory = $transaction->factory;
            $driver = $transaction->driver;
            $driverLabel = $driver
                ? ($driver->full_name ?? $driver->uname ?? '—')
                : '—';

            app(NotificationDispatcherService::class)->dispatch(
                'transaction_checkin',
                'รายการเริ่มดำเนินการ',
                'รายการ #'.$transaction->ref_no.' จาก '.($hospital->hospital_name ?? '—').' ถึงหน้างานแล้ว โดย '.$driverLabel,
                [
                    'transaction_id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $hospital->hospital_name ?? '',
                    'factory_name' => $factory?->full_name ?? '',
                    'driver_name' => $driver?->full_name ?? '',
                    'checkin_at' => $transaction->checked_in_at?->format('Y-m-d H:i:s'),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'address' => $chkAddress,
                    'checkin_source' => 'web',
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('notifyWebCheckIn failed', [
                'transaction_id' => $transaction->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function notifyHospitalCheckOut(Transaction $transaction): void
    {
        try {
            app(NotificationDispatcherService::class)->dispatch(
                'transaction_hospital_checkout',
                'ออกจากโรงพยาบาลแล้ว',
                'รายการ #'.$transaction->ref_no.' เช็คเอาท์จาก '.($transaction->hospital->hospital_name ?? '—').' — กำลังส่งไปยังศูนย์กำจัด',
                [
                    'transaction_id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $transaction->hospital->hospital_name ?? '',
                    'factory_name' => $transaction->factory?->full_name ?? '',
                    'hospital_checked_out_at' => $transaction->hospital_checked_out_at?->format('Y-m-d H:i:s'),
                ],
            );
        } catch (\Throwable $e) {
            Log::warning('notifyHospitalCheckOut failed', [
                'transaction_id' => $transaction->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function notifyWebCompleted(Transaction $transaction): void
    {
        app(NotificationDispatcherService::class)->dispatch(
            'transaction_completed',
            'รายการเสร็จสิ้น',
            'รายการ #'.$transaction->ref_no.' รับมอบที่ศูนย์กำจัดแล้ว โดย '.($transaction->driver->full_name ?? $transaction->driver->uname ?? '—'),
            [
                'transaction_id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'hospital_name' => $transaction->hospital->hospital_name ?? '',
                'factory_name' => $transaction->factory?->full_name ?? '',
                'completed_at' => $transaction->completed_at?->format('Y-m-d H:i:s'),
                'completed_source' => 'factory_complete',
            ],
        );
    }

    public function notifyFactoryVisitBulkApproved(
        FactoryVisit $visit,
        int $approvedCount,
    ): void {
        if ($approvedCount < 1) {
            return;
        }

        $visit->loadMissing(['factory', 'car']);

        app(NotificationDispatcherService::class)->dispatch(
            'transaction_completed',
            'อนุมัติรายการเก็บขน',
            'อนุมัติ '.$approvedCount.' รายการที่ '.($visit->factory?->full_name ?? 'ศูนย์กำจัด')
                .' — รถ '.($visit->car?->car_no ?? '—'),
            [
                'factory_visit_id' => $visit->id,
                'factory_id' => $visit->factory_id,
                'factory_name' => $visit->factory?->full_name ?? '',
                'car_id' => $visit->car_id,
                'car_no' => $visit->car?->car_no ?? '',
                'approved_count' => $approvedCount,
                'completed_source' => 'factory_visit_bulk_approve',
            ],
        );
    }

    /** @return array{fnsuccess: string, message: string, line_sent?: bool} */
    private function fail(string $message, bool $lineSent = false): array
    {
        return [
            'fnsuccess' => 'false',
            'message' => $message,
            'line_sent' => $lineSent,
        ];
    }

    /**
     * บันทึกรายละเอียดถัง/น้ำหนักจากเว็บ (ทดสอบ flow — ปกติมาจากมือถือ)
     *
     * @param  list<array{qrcode?: ?string, tank_weight: float|string, waste_weight: float|string}>  $rows
     */
    private function syncWebCollectionDetails(
        Transaction $transaction,
        array $rows,
        ?int $updateBy,
        bool $recordEditHistory = true,
    ): void {
        $history = app(TransactionEditHistoryService::class);
        $before = $history->sumDetailWeights($transaction);
        $existing = $transaction->details()
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->orderBy('seq')
            ->get();
        $hadExistingWeights = $existing->isNotEmpty()
            && (($before['sum_gross'] ?? 0) > 0.001 || ($before['sum_waste'] ?? 0) > 0.001);

        foreach ($rows as $index => $row) {
            $tankWeight = round(max(0, (float) ($row['tank_weight'] ?? 0)), 2);
            $wasteWeight = round(max(0, (float) ($row['waste_weight'] ?? 0)), 2);
            $totalWeight = round($tankWeight + $wasteWeight, 2);
            $this->assertWeightWithinColumnLimit($tankWeight, $wasteWeight, $totalWeight, $index);
            $qrcode = trim((string) ($row['qrcode'] ?? ''));
            $tank = $qrcode !== '' ? TankQr::findTankByScan($qrcode) : null;
            $qrId = $tank ? (int) $tank->id : 0;
            $isScan = $tank !== null ? 'Y' : 'N';
            $seq = $index + 1;

            /** @var TransactionDtl|null $detail */
            $detail = $existing->get($index);

            $payload = [
                'seq' => $seq,
                'waste_type_id' => (int) $transaction->waste_type_id,
                'qr_id' => $qrId,
                'tank_weight' => $tankWeight,
                'waste_weight' => $wasteWeight,
                'tank_waste_weight' => $totalWeight,
                'is_scan' => $isScan,
                'update_by' => $updateBy,
            ];

            if ($detail instanceof TransactionDtl) {
                $detail->update($payload);
            } else {
                TransactionDtl::create(array_merge($payload, [
                    'transaction_id' => $transaction->id,
                    'inactive' => 0,
                ]));
            }
        }

        for ($i = count($rows); $i < $existing->count(); $i++) {
            /** @var TransactionDtl $extra */
            $extra = $existing[$i];
            $extra->update(['inactive' => 1, 'update_by' => $updateBy]);
        }

        if ($recordEditHistory && $hadExistingWeights && $updateBy) {
            $transaction->unsetRelation('details');
            $after = $history->sumDetailWeights($transaction->fresh() ?? $transaction);
            $history->recordWeightEdit(
                $transaction,
                $before,
                $after,
                (int) $updateBy,
            );
        }
    }

    /**
     * บันทึกน้ำหนักรวมถังจากเว็บตอนรับมอบที่ศูนย์กำจัด
     *
     * @param  list<array{qrcode?: ?string, gross_weight: float|string}>  $rows
     */
    private function syncWebCollectionGrossDetails(
        Transaction $transaction,
        array $rows,
        ?int $updateBy,
        bool $recordEditHistory = true,
    ): void {
        $history = app(TransactionEditHistoryService::class);
        $before = $history->sumDetailWeights($transaction);
        $existing = $transaction->details()
            ->where('inactive', 0)
            ->whereNull('delete_at')
            ->orderBy('seq')
            ->get();
        $hadExistingWeights = $existing->isNotEmpty()
            && (($before['sum_gross'] ?? 0) > 0.001 || ($before['sum_waste'] ?? 0) > 0.001);

        foreach ($rows as $index => $row) {
            $gross = round(max(0, (float) ($row['gross_weight'] ?? 0)), 2);
            $qrcode = trim((string) ($row['qrcode'] ?? ''));
            $tank = $qrcode !== '' ? TankQr::findTankByScan($qrcode) : null;
            $qrId = $tank ? (int) $tank->id : 0;
            $isScan = $tank !== null ? 'Y' : 'N';
            $seq = $index + 1;

            /** @var TransactionDtl|null $detail */
            $detail = $existing->get($index);

            $tankWeight = 0.0;
            if ($tank !== null) {
                $tankWeight = round((float) ($tank->tank_weight ?? 0), 2);
            } elseif ($detail instanceof TransactionDtl) {
                $tankWeight = round((float) $detail->tank_weight, 2);
            }

            $wasteWeight = max(0, round($gross - $tankWeight, 2));
            $this->assertWeightWithinColumnLimit($tankWeight, $wasteWeight, $gross, $index);

            $payload = [
                'seq' => $seq,
                'waste_type_id' => (int) $transaction->waste_type_id,
                'qr_id' => $qrId,
                'tank_weight' => $tankWeight,
                'waste_weight' => $wasteWeight,
                'tank_waste_weight' => $gross,
                'is_scan' => $isScan,
                'update_by' => $updateBy,
            ];

            if ($detail instanceof TransactionDtl) {
                $detail->update($payload);
            } else {
                TransactionDtl::create(array_merge($payload, [
                    'transaction_id' => $transaction->id,
                    'inactive' => 0,
                ]));
            }
        }

        for ($i = count($rows); $i < $existing->count(); $i++) {
            /** @var TransactionDtl $extra */
            $extra = $existing[$i];
            $extra->update(['inactive' => 1, 'update_by' => $updateBy]);
        }

        if ($recordEditHistory && $hadExistingWeights && $updateBy) {
            $transaction->unsetRelation('details');
            $after = $history->sumDetailWeights($transaction->fresh() ?? $transaction);
            $history->recordWeightEdit(
                $transaction,
                $before,
                $after,
                (int) $updateBy,
            );
        }
    }

    private function assertWeightWithinColumnLimit(
        float $tankWeight,
        float $wasteWeight,
        float $totalWeight,
        int $index,
    ): void {
        $max = TransactionDtl::WEIGHT_MAX_KG;
        $over = $tankWeight > $max || $wasteWeight > $max || $totalWeight > $max;
        if (! $over) {
            return;
        }

        $row = $index + 1;
        throw ValidationException::withMessages([
            "details.{$index}.tank_weight" => "น้ำหนักถัง/มูลฝอยรายการที่ {$row} เกินขีดจำกัดที่ระบบรองรับ (สูงสุด ".number_format($max, 2).' กก.)',
        ]);
    }
}
