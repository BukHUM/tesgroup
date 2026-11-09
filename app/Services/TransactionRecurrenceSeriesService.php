<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionRecurrenceSeries;
use App\Support\TransactionEditEligibility;
use App\Support\TransactionListStatus;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionRecurrenceSeriesService
{
    public function __construct(
        private readonly TransactionRecurrenceSeriesBackfillService $backfill,
    ) {}

    /**
     * @param  array<string, mixed>|null  $schedule
     */
    public function createMetadata(
        string $seriesId,
        int $hospitalId,
        ?int $factoryId,
        ?int $routeParentZoneId,
        string $frequency,
        ?array $schedule,
        Carbon $docDateStart,
        Carbon $repeatUntil,
        int $occurrenceCount,
        ?int $anchorTransactionId,
        int $createdBy,
    ): TransactionRecurrenceSeries {
        return TransactionRecurrenceSeries::create([
            'id' => $seriesId,
            'hospital_id' => $hospitalId,
            'factory_id' => $factoryId,
            'route_parent_zone_id' => $routeParentZoneId,
            'anchor_transaction_id' => $anchorTransactionId,
            'frequency' => $frequency,
            'schedule_json' => $schedule,
            'doc_date_start' => $docDateStart->toDateString(),
            'repeat_until' => $repeatUntil->toDateString(),
            'occurrence_count' => $occurrenceCount,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * @return array{
     *     series: ?TransactionRecurrenceSeries,
     *     siblings: Collection<int, Transaction>,
     *     stats: array{total: int, completed: int, pending: int, overdue: int, editable: int},
     *     can_extend: bool,
     *     extend_hint: ?string
     * }
     */
    public function contextForTransaction(Transaction $transaction): array
    {
        if (! $transaction->recurrence_series_id) {
            return [
                'series' => null,
                'siblings' => collect(),
                'stats' => ['total' => 0, 'completed' => 0, 'pending' => 0, 'overdue' => 0, 'editable' => 0],
                'can_extend' => false,
                'extend_hint' => null,
            ];
        }

        $seriesId = $transaction->recurrence_series_id;
        $siblings = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->orderBy('recurrence_index')
            ->get(['id', 'ref_no', 'doc_date', 'time_in', 'time_out', 'recurrence_index', 'recurrence_overridden',
                'inactive', 'completed_at', 'checked_in_at', 'departure_started_at',
                'request_edit_by', 'approve_edit_by', 'edit_by']);

        $stats = [
            'total' => $siblings->count(),
            'completed' => 0,
            'pending' => 0,
            'overdue' => 0,
            'editable' => 0,
        ];

        foreach ($siblings as $row) {
            $status = TransactionListStatus::resolve($row);
            if ($status['key'] === 'completed') {
                $stats['completed']++;
            } elseif ($status['key'] === 'overdue') {
                $stats['overdue']++;
            } else {
                $stats['pending']++;
            }
            if (TransactionEditEligibility::canEdit($row)) {
                $stats['editable']++;
            }
        }

        $series = TransactionRecurrenceSeries::find($seriesId)
            ?? $this->backfill->ensureMetadata($seriesId);
        [$canExtend, $extendHint] = $this->extendability($series, $siblings);

        return [
            'series' => $series,
            'siblings' => $siblings,
            'stats' => $stats,
            'can_extend' => $canExtend,
            'extend_hint' => $extendHint,
        ];
    }

    /**
     * @return array{created_count: int, message: string, created_ids: list<int>}
     */
    public function extend(string $seriesId, TransactionRecurrenceService $recurrence): array
    {
        $series = TransactionRecurrenceSeries::find($seriesId)
            ?? $this->backfill->ensureMetadata($seriesId);
        if (! $series) {
            throw ValidationException::withMessages([
                'series' => 'ไม่พบ metadata ชุดล่วงหน้า — ไม่สามารถขยายอัตโนมัติได้',
            ]);
        }

        $siblings = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->orderByDesc('recurrence_index')
            ->get();

        if ($siblings->isEmpty()) {
            throw ValidationException::withMessages([
                'series' => 'ไม่พบรายการในชุดนี้',
            ]);
        }

        [$canExtend, $hint] = $this->extendability($series, $siblings->reverse()->values());
        if (! $canExtend) {
            throw ValidationException::withMessages([
                'series' => $hint ?? 'ไม่สามารถขยายชุดนี้ได้',
            ]);
        }

        $lastTx = $siblings->first();
        $hospital = Hospital::query()
            ->select('id', 'contract_end_date')
            ->findOrFail((int) $series->hospital_id);

        $contractEnd = $hospital->contract_end_date;
        $repeatUntil = $series->repeat_until->copy()->startOfDay();
        if ($contractEnd !== null && $contractEnd->copy()->startOfDay()->lt($repeatUntil)) {
            $repeatUntil = $contractEnd->copy()->startOfDay();
        }

        $start = Carbon::parse($lastTx->doc_date)->addDay()->startOfDay();
        if ($start->gt($repeatUntil)) {
            return [
                'created_count' => 0,
                'message' => 'ครบช่วงวันที่ของชุดแล้ว ไม่มีรายการใหม่ที่จะสร้าง',
                'created_ids' => [],
            ];
        }

        $frequency = (string) $series->frequency;
        if ($frequency === 'flexible') {
            $schedule = $series->schedule_json ?? [];
            $occurrences = $recurrence->buildOccurrencesFromFlexibleSchedule(
                $start,
                $repeatUntil,
                is_array($schedule) ? $schedule : [],
                $contractEnd,
            );
        } else {
            $docDates = $recurrence->buildDocDates($start, $frequency, $repeatUntil, $contractEnd);
            $occurrences = array_map(fn (string $docDate) => [
                'doc_date' => $docDate,
                'time_in' => $lastTx->time_in,
                'time_out' => $lastTx->time_out,
            ], $docDates);
        }

        $remainingCap = TransactionRecurrenceService::MAX_OCCURRENCES - $siblings->count();
        if ($remainingCap <= 0) {
            throw ValidationException::withMessages([
                'series' => 'ชุดนี้มีรายการครบ '.TransactionRecurrenceService::MAX_OCCURRENCES.' รายการแล้ว',
            ]);
        }

        if (count($occurrences) > $remainingCap) {
            $occurrences = array_slice($occurrences, 0, $remainingCap);
        }

        if ($occurrences === []) {
            return [
                'created_count' => 0,
                'message' => 'ไม่มีวันที่เข้าเก็บขนเพิ่มในช่วงที่เหลือ',
                'created_ids' => [],
            ];
        }

        $anchorId = (int) ($series->anchor_transaction_id
            ?: Transaction::query()
                ->where('recurrence_series_id', $seriesId)
                ->where('recurrence_index', 0)
                ->value('id')
            ?: $lastTx->id);

        $template = $lastTx->only([
            'hospital_id', 'route_parent_zone_id', 'factory_id', 'driver_id',
            'car_id', 'waste_type_id', 'note', 'tankcar', 'qty',
            'plan_id', 'plan_group', 'contract_id', 'tn_contract_id',
        ]);

        $personnel = app(TransactionPersonnelService::class);
        $personnelPayload = [
            'driver_id' => $personnel->resolveDriverId($lastTx),
            'workers' => collect(range(1, 5))
                ->mapWithKeys(fn (int $seq) => [$seq => $personnel->resolveWorkerId($lastTx, $seq)])
                ->filter()
                ->all(),
        ];

        $nextIndex = (int) $lastTx->recurrence_index + 1;
        $createdIds = [];
        $userId = (int) auth()->id();

        DB::transaction(function () use (
            $occurrences, $seriesId, $template, $anchorId, &$nextIndex, $userId, &$createdIds, $series, $siblings, $personnel, $personnelPayload
        ) {
            foreach ($occurrences as $occurrence) {
                $transaction = Transaction::create(array_merge($template, [
                    'doc_date' => $occurrence['doc_date'],
                    'time_in' => $occurrence['time_in'],
                    'time_out' => $occurrence['time_out'],
                    'recurrence_series_id' => $seriesId,
                    'recurrence_index' => $nextIndex,
                    'recurrence_overridden' => false,
                    'ref_transaction_id' => $anchorId,
                    'created_by' => $userId,
                ]));
                $personnel->persistPersonnel(
                    (int) $transaction->id,
                    $personnelPayload['driver_id'],
                    $personnelPayload['workers'],
                );
                $createdIds[] = (int) $transaction->id;
                $nextIndex++;
            }

            $series->update([
                'occurrence_count' => $siblings->count() + count($occurrences),
            ]);
        });

        $count = count($createdIds);

        return [
            'created_count' => $count,
            'message' => $count > 0
                ? "ขยายชุดล่วงหน้าเพิ่ม {$count} รายการเรียบร้อยแล้ว"
                : 'ไม่มีรายการใหม่ที่สร้าง',
            'created_ids' => $createdIds,
        ];
    }

    /**
     * @param  Collection<int, Transaction>|iterable<Transaction>  $siblings
     * @return array{0: bool, 1: ?string}
     */
    private function extendability(?TransactionRecurrenceSeries $series, iterable $siblings): array
    {
        if (! $series) {
            return [false, 'ชุดนี้สร้างก่อนมี metadata — ไม่สามารถขยายอัตโนมัติได้'];
        }

        $collection = $siblings instanceof Collection ? $siblings : collect($siblings);
        $last = $collection->sortByDesc('recurrence_index')->first();
        if (! $last) {
            return [false, 'ไม่พบรายการในชุด'];
        }

        $lastDate = Carbon::parse($last->doc_date)->startOfDay();
        $repeatUntil = $series->repeat_until->copy()->startOfDay();

        if ($lastDate->gte($repeatUntil)) {
            return [false, 'ครบช่วงวันที่ของชุดแล้ว ('.$repeatUntil->format('d/m/Y').')'];
        }

        return [true, null];
    }
}
