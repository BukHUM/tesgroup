<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\Transaction;
use App\Models\TransactionRecurrenceSeries;
use App\Support\HospitalCollectionSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TransactionRecurrenceSeriesBackfillService
{
    /**
     * @return array{created: int, skipped: int, errors: list<string>}
     */
    public function backfill(?string $seriesId = null, bool $dryRun = false): array
    {
        $result = ['created' => 0, 'skipped' => 0, 'errors' => []];

        foreach ($this->seriesIdsNeedingBackfill($seriesId) as $id) {
            try {
                if ($this->backfillOne($id, $dryRun)) {
                    $result['created']++;
                } else {
                    $result['skipped']++;
                }
            } catch (\Throwable $e) {
                $result['errors'][] = "{$id}: {$e->getMessage()}";
            }
        }

        return $result;
    }

    public function ensureMetadata(string $seriesId): ?TransactionRecurrenceSeries
    {
        $existing = TransactionRecurrenceSeries::find($seriesId);
        if ($existing) {
            return $existing;
        }

        if (! $this->backfillOne($seriesId, false)) {
            return null;
        }

        return TransactionRecurrenceSeries::find($seriesId);
    }

    /**
     * @return Collection<int, string>
     */
    public function seriesIdsNeedingBackfill(?string $seriesId = null): Collection
    {
        $query = DB::table('tb_transaction')
            ->whereNotNull('recurrence_series_id')
            ->select('recurrence_series_id')
            ->distinct();

        if ($seriesId !== null && $seriesId !== '') {
            $query->where('recurrence_series_id', $seriesId);
        }

        $ids = $query->pluck('recurrence_series_id');

        if ($ids->isEmpty()) {
            return collect();
        }

        $existing = TransactionRecurrenceSeries::query()
            ->whereIn('id', $ids)
            ->pluck('id');

        return $ids->diff($existing)->values();
    }

    private function backfillOne(string $seriesId, bool $dryRun): bool
    {
        if (TransactionRecurrenceSeries::find($seriesId)) {
            return false;
        }

        $transactions = Transaction::query()
            ->where('recurrence_series_id', $seriesId)
            ->orderBy('recurrence_index')
            ->get();

        if ($transactions->isEmpty()) {
            return false;
        }

        $anchor = $transactions->firstWhere('recurrence_index', 0) ?? $transactions->first();
        [$frequency, $schedule] = $this->inferPattern($transactions);
        $repeatUntil = $this->resolveRepeatUntil($transactions, (int) $anchor->hospital_id);

        if ($dryRun) {
            return true;
        }

        TransactionRecurrenceSeries::create([
            'id' => $seriesId,
            'hospital_id' => (int) $anchor->hospital_id,
            'factory_id' => $anchor->factory_id ? (int) $anchor->factory_id : null,
            'route_parent_zone_id' => $anchor->route_parent_zone_id ? (int) $anchor->route_parent_zone_id : null,
            'anchor_transaction_id' => (int) $anchor->id,
            'frequency' => $frequency,
            'schedule_json' => $schedule,
            'doc_date_start' => Carbon::parse($anchor->doc_date)->toDateString(),
            'repeat_until' => $repeatUntil->toDateString(),
            'occurrence_count' => $transactions->count(),
            'created_by' => $anchor->created_by ? (int) $anchor->created_by : null,
        ]);

        return true;
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     * @return array{0: string, 1: ?array<string, mixed>}
     */
    private function inferPattern(Collection $transactions): array
    {
        if ($transactions->count() <= 1) {
            return ['weekly', null];
        }

        $dates = $transactions
            ->map(fn (Transaction $t) => Carbon::parse($t->doc_date)->startOfDay())
            ->values();

        $gaps = [];
        for ($i = 1; $i < $dates->count(); $i++) {
            $gaps[] = (int) $dates[$i - 1]->diffInDays($dates[$i]);
        }

        if ($gaps === []) {
            return ['weekly', null];
        }

        $uniqueGaps = array_values(array_unique($gaps));
        if (count($uniqueGaps) === 1) {
            return match ($uniqueGaps[0]) {
                1 => ['daily', null],
                7 => ['weekly', null],
                14 => ['biweekly', null],
                default => $this->flexibleFromTransactions($transactions),
            };
        }

        $monthlyLike = count(array_filter($gaps, fn (int $g) => $g >= 28 && $g <= 31)) === count($gaps);
        if ($monthlyLike) {
            return ['monthly', null];
        }

        return $this->flexibleFromTransactions($transactions);
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function flexibleFromTransactions(Collection $transactions): array
    {
        $schedule = HospitalCollectionSchedule::empty();

        foreach ($transactions as $transaction) {
            $dayKey = (string) Carbon::parse($transaction->doc_date)->dayOfWeekIso;
            $from = HospitalCollectionSchedule::normalizeTime((string) ($transaction->time_in ?? ''));
            $to = HospitalCollectionSchedule::normalizeTime((string) ($transaction->time_out ?? ''));

            if ($from === '') {
                continue;
            }

            $day = $schedule['days'][$dayKey] ?? HospitalCollectionSchedule::emptyDay();
            $day['enabled'] = true;

            $slot = ['from' => $from, 'to' => $to !== '' ? $to : $from];
            $exists = false;
            foreach ($day['slots'] as $existing) {
                if (($existing['from'] ?? '') === $slot['from'] && ($existing['to'] ?? '') === $slot['to']) {
                    $exists = true;
                    break;
                }
            }

            if (! $exists) {
                $day['slots'][] = $slot;
            }

            $schedule['days'][$dayKey] = $day;
        }

        return ['flexible', HospitalCollectionSchedule::normalize($schedule) ?? $schedule];
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     */
    private function resolveRepeatUntil(Collection $transactions, int $hospitalId): Carbon
    {
        $lastDate = Carbon::parse($transactions->last()->doc_date)->startOfDay();
        $hospital = Hospital::query()
            ->select('id', 'contract_end_date')
            ->find($hospitalId);

        $contractEnd = $hospital?->contract_end_date?->copy()->startOfDay();
        if ($contractEnd !== null) {
            return $contractEnd;
        }

        return $lastDate->copy()->addYear();
    }
}
