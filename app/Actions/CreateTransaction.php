<?php

declare(strict_types=1);

namespace App\Actions;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Services\TransactionPersonnelService;
use App\Services\TransactionRecurrenceSeriesService;
use App\Services\TransactionRecurrenceService;
use App\Services\TransactionTankService;
use App\Services\TransactionWriteGuard;
use App\Support\TransactionPersonnelPayload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One business write: create one or more scheduled collection transactions.
 *
 * @phpstan-type CreateResult array{
 *   transactions: list<Transaction>,
 *   hospital: Hospital,
 *   series_id: string|null,
 *   occurrences: list<array{doc_date: string, time_in: mixed, time_out: mixed}>
 * }
 */
final class CreateTransaction
{
    public function __construct(
        private readonly TransactionWriteGuard $writeGuard,
        private readonly TransactionRecurrenceService $recurrence,
        private readonly TransactionRecurrenceSeriesService $seriesService,
        private readonly TransactionTankService $tankService,
        private readonly TransactionPersonnelService $personnelService,
    ) {}

    /**
     * @return CreateResult
     */
    public function handle(StoreTransactionRequest $request): array
    {
        $this->writeGuard->assertRouteHospitalAndFactory(
            (int) $request->route_parent_zone_id,
            (int) $request->hospital_id,
            (int) $request->factory_id,
            (string) $request->input('delivery_mode') === 'via_transfer'
        );
        if ($request->filled('car_id') && (int) $request->car_id > 0) {
            $this->writeGuard->assertCarMatchesRoute((int) $request->route_parent_zone_id, (int) $request->car_id);
        }
        $this->writeGuard->assertDistinctWorkerSlots($request);
        $this->writeGuard->assertDailyCrewConsistency($request);
        $this->writeGuard->assertPersonnelOnRequestRoute($request);

        $hospital = Hospital::query()
            ->select('id', 'hospital_name', 'contract_end_date', 'collection_schedule_strict')
            ->findOrFail((int) $request->hospital_id);

        $occurrences = [[
            'doc_date' => $request->date('doc_date')->toDateString(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
        ]];
        $seriesId = null;
        $repeatFrequency = null;
        $flexSchedule = null;
        $repeatUntilDate = null;

        if ($request->boolean('repeat_enabled')) {
            $repeatUntil = $request->date('repeat_until');
            $repeatUntilDate = $repeatUntil;
            $contractEnd = $hospital->contract_end_date;
            $frequency = (string) $request->repeat_frequency;
            $repeatFrequency = $frequency;

            if ($contractEnd !== null && $repeatUntil->gt($contractEnd)) {
                throw ValidationException::withMessages([
                    'repeat_until' => 'วันสิ้นสุดทำซ้ำต้องไม่เกินวันสิ้นสุดสัญญาโรงพยาบาล ('.$contractEnd->format('d/m/Y').')',
                ]);
            }

            if ($frequency === 'flexible') {
                $schedule = $this->recurrence->validateFlexibleSchedule($request->input('repeat_schedule_json'));
                $flexSchedule = $schedule;
                $occurrences = $this->recurrence->buildOccurrencesFromFlexibleSchedule(
                    $request->date('doc_date'),
                    $repeatUntil,
                    $schedule,
                    $contractEnd,
                );
            } else {
                $docDates = $this->recurrence->buildDocDates(
                    $request->date('doc_date'),
                    $frequency,
                    $repeatUntil,
                    $contractEnd,
                );
                $occurrences = array_map(fn (string $docDate) => [
                    'doc_date' => $docDate,
                    'time_in' => $request->time_in,
                    'time_out' => $request->time_out,
                ], $docDates);
            }

            if ($occurrences === []) {
                throw ValidationException::withMessages([
                    'repeat_until' => 'ไม่มีวันที่เข้าเก็บขนในช่วงที่เลือก (ตรวจสอบวันที่เริ่ม ตารางวัน–เวลา และวันสิ้นสุดสัญญา)',
                ]);
            }

            if (count($occurrences) > TransactionRecurrenceService::MAX_OCCURRENCES) {
                throw ValidationException::withMessages([
                    'repeat_batch' => 'จำนวนรายการที่จะสร้างเกิน '.TransactionRecurrenceService::MAX_OCCURRENCES.' รายการ — ลดช่วงวันที่หรือเปลี่ยนความถี่',
                ]);
            }

            $seriesId = (string) Str::uuid();
        }

        $this->writeGuard->assertHospitalAvailableForDates(
            (int) $request->hospital_id,
            array_column($occurrences, 'doc_date'),
        );
        $this->writeGuard->assertUniquePersonnelPerDateInBatch($occurrences);
        $this->writeGuard->assertPersonnelAvailableForDates($request, array_column($occurrences, 'doc_date'));

        $basePayload = $this->writeGuard->transactionPayloadFromRequest($request);
        $created = [];
        $anchorId = null;
        $userId = (int) auth()->id();

        DB::transaction(function () use (
            $request,
            $occurrences,
            $seriesId,
            $basePayload,
            $repeatFrequency,
            $flexSchedule,
            $repeatUntilDate,
            $hospital,
            $userId,
            &$created,
            &$anchorId
        ) {
            $this->writeGuard->syncHospitalCollectionScheduleStrictFromForm($request, $hospital);

            foreach ($occurrences as $index => $occurrence) {
                $row = array_merge($basePayload, [
                    'doc_date' => $occurrence['doc_date'],
                    'time_in' => $occurrence['time_in'],
                    'time_out' => $occurrence['time_out'],
                    'recurrence_series_id' => $seriesId,
                    'recurrence_index' => $index,
                    'recurrence_overridden' => false,
                    'ref_transaction_id' => $index > 0 ? $anchorId : null,
                ]);

                $transaction = Transaction::create($row);
                if ($index === 0) {
                    $anchorId = $transaction->id;
                }
                $created[] = $transaction;

                if ($index === 0 && $request->has('details') && is_array($request->details)) {
                    foreach ($request->details as $detailIndex => $detail) {
                        if (! empty($detail['waste_type_id']) && ! empty($detail['qr_id'])) {
                            TransactionDtl::create([
                                'transaction_id' => $transaction->id,
                                'seq' => $detailIndex + 1,
                                'waste_type_id' => $detail['waste_type_id'],
                                'qr_id' => $detail['qr_id'],
                                'tank_weight' => $detail['tank_weight'] ?? 0,
                                'waste_weight' => $detail['waste_weight'] ?? 0,
                                'tank_waste_weight' => ($detail['tank_weight'] ?? 0) + ($detail['waste_weight'] ?? 0),
                                'is_scan' => $detail['is_scan'] ?? 'N',
                                'update_by' => $userId,
                            ]);
                        }
                    }
                }
            }

            if ($seriesId && $repeatFrequency && $repeatUntilDate && $anchorId) {
                $this->seriesService->createMetadata(
                    $seriesId,
                    (int) $request->hospital_id,
                    (string) $request->input('delivery_mode') === 'via_transfer' ? null : (int) $request->factory_id,
                    (int) $request->route_parent_zone_id,
                    $repeatFrequency,
                    $flexSchedule,
                    $request->date('doc_date'),
                    $repeatUntilDate,
                    count($occurrences),
                    (int) $anchorId,
                    $userId,
                );
            }
        });

        $personnelPayload = TransactionPersonnelPayload::fromRequest($request);
        $wasteTypeId = (int) $request->waste_type_id;
        foreach ($created as $tx) {
            $this->tankService->afterSave($tx, null, $wasteTypeId);
            $this->personnelService->afterSave($tx, $personnelPayload);
        }

        return [
            'transactions' => $created,
            'hospital' => $hospital,
            'series_id' => $seriesId,
            'occurrences' => $occurrences,
        ];
    }
}
