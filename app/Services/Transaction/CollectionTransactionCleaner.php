<?php

namespace App\Services\Transaction;

use App\Support\SchemaCache;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * ล้างบันทึกรายการเก็บขน (tb_transaction และตารางที่เกี่ยวข้อง) สำหรับทดสอบ seeder ใหม่
 */
class CollectionTransactionCleaner
{
    /**
     * @return array<string, int|list<string>>
     */
    public function preview(bool $includeInactive = false, bool $includeArchive = true, int $sampleLimit = 10): array
    {
        return array_merge(
            $this->counts($includeInactive, $includeArchive),
            [
                'sample_ref_nos' => $this->sampleRefNos($includeInactive, $sampleLimit),
            ]
        );
    }

    /**
     * @return array<string, int>
     */
    public function clear(bool $includeInactive = false, bool $includeArchive = true): array
    {
        $counts = $this->counts($includeInactive, $includeArchive);

        if ($this->totalRows($counts) === 0) {
            return $counts;
        }

        DB::transaction(function () use ($includeInactive, $includeArchive) {
            $this->deleteSatisfaction($includeInactive);
            $this->deleteLineMessageLogs($includeInactive);
            $this->deleteFactoryVisits();
            $this->deleteCheckins($includeInactive);
            $this->deleteChildRows('tb_transaction_sign', $includeInactive, $includeArchive, 'tb_transaction_sign_archive', 'transaction_id');
            $this->deleteChildRows('tb_transaction_worker', $includeInactive, false, null, 'transaction_id');
            $this->deleteChildRows('tb_transaction_emp', $includeInactive, $includeArchive, 'tb_transaction_emp_archive', 'tn_id');
            $this->deleteChildRows('tb_transaction_dtl', $includeInactive, $includeArchive, 'tb_transaction_dtl_archive', 'transaction_id');
            $this->deleteHeaders('tb_transaction', $includeInactive, $includeArchive, 'tb_transaction_archive');
            $this->resetRecurrenceSeries();
            $this->resetRefDailySeq();
        });

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    protected function counts(bool $includeInactive, bool $includeArchive): array
    {
        return [
            'transactions' => $this->countHeaders('tb_transaction', $includeInactive)
                + ($includeArchive ? $this->countHeaders('tb_transaction_archive', $includeInactive) : 0),
            'transaction_details' => $this->countChildRows('tb_transaction_dtl', $includeInactive, $includeArchive, 'tb_transaction_dtl_archive', 'transaction_id'),
            'transaction_workers' => $this->countChildRows('tb_transaction_worker', $includeInactive, false, null, 'transaction_id'),
            'transaction_signs' => $this->countChildRows('tb_transaction_sign', $includeInactive, $includeArchive, 'tb_transaction_sign_archive', 'transaction_id'),
            'transaction_employees' => $this->countChildRows('tb_transaction_emp', $includeInactive, $includeArchive, 'tb_transaction_emp_archive', 'tn_id'),
            'collection_satisfactions' => $this->countSatisfactions($includeInactive),
            'collection_satisfaction_media' => $this->countSatisfactionMedia($includeInactive),
            'line_message_logs' => $this->countLineMessageLogs($includeInactive),
            'factory_visits' => SchemaCache::hasTable('tb_factory_visit')
                ? (int) DB::table('tb_factory_visit')->count()
                : 0,
            'factory_visit_transactions' => SchemaCache::hasTable('tb_factory_visit_transaction')
                ? (int) DB::table('tb_factory_visit_transaction')->count()
                : 0,
            'checkins' => $this->countCheckins($includeInactive),
            'recurrence_series' => SchemaCache::hasTable('tb_transaction_recurrence_series')
                ? (int) DB::table('tb_transaction_recurrence_series')->count()
                : 0,
            'ref_daily_seq' => SchemaCache::hasTable('tb_transaction_ref_daily_seq')
                ? (int) DB::table('tb_transaction_ref_daily_seq')->count()
                : 0,
        ];
    }

    /**
     * @param  array<string, int>  $counts
     */
    protected function totalRows(array $counts): int
    {
        unset($counts['ref_daily_seq']);

        return array_sum($counts);
    }

    /**
     * @return list<string>
     */
    protected function sampleRefNos(bool $includeInactive, int $limit): array
    {
        if (! SchemaCache::hasTable('tb_transaction')) {
            return [];
        }

        $query = DB::table('tb_transaction')->orderByDesc('id')->limit($limit);
        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        return $query->pluck('ref_no')->map(fn ($ref) => (string) $ref)->all();
    }

    protected function deleteSatisfaction(bool $includeInactive): void
    {
        if (! SchemaCache::hasTable('tb_collection_satisfaction')) {
            return;
        }

        $query = DB::table('tb_collection_satisfaction');
        if (! $includeInactive) {
            $query->whereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
        }

        $satisfactionIds = (clone $query)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if ($satisfactionIds !== [] && SchemaCache::hasTable('tb_collection_satisfaction_media')) {
            foreach (array_chunk($satisfactionIds, 500) as $chunk) {
                DB::table('tb_collection_satisfaction_media')
                    ->whereIn('collection_satisfaction_id', $chunk)
                    ->delete();
            }
        }

        (clone $query)->delete();
    }

    protected function deleteLineMessageLogs(bool $includeInactive): void
    {
        if (! SchemaCache::hasTable('tb_line_message_log')) {
            return;
        }

        $query = DB::table('tb_line_message_log')->whereNotNull('transaction_id');
        if (! $includeInactive) {
            $query->whereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
        }

        $query->delete();
    }

    protected function deleteFactoryVisits(): void
    {
        if (SchemaCache::hasTable('tb_factory_visit_transaction')) {
            DB::table('tb_factory_visit_transaction')->delete();
        }
        if (SchemaCache::hasTable('tb_factory_visit')) {
            DB::table('tb_factory_visit')->delete();
        }
    }

    protected function deleteCheckins(bool $includeInactive): void
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return;
        }

        DB::table('tb_checkin')
            ->where(function (Builder $q) use ($includeInactive) {
                $q->whereIn('checkin_type', ['car', 'emp']);
                if (! $includeInactive) {
                    $q->orWhereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
                } else {
                    $q->orWhereNotNull('transaction_id');
                }
            })
            ->delete();
    }

    protected function deleteChildRows(
        string $table,
        bool $includeInactive,
        bool $includeArchive,
        ?string $archiveTable,
        string $foreignColumn = 'transaction_id',
    ): void {
        if (SchemaCache::hasTable($table) && SchemaCache::hasColumn($table, $foreignColumn)) {
            $query = DB::table($table);
            if (! $includeInactive) {
                $query->whereIn($foreignColumn, $this->transactionIdSubquery('tb_transaction', false));
            }
            $query->delete();
        }

        if ($includeArchive && $archiveTable !== null && SchemaCache::hasTable($archiveTable) && SchemaCache::hasColumn($archiveTable, $foreignColumn)) {
            $query = DB::table($archiveTable);
            if (! $includeInactive && SchemaCache::hasTable('tb_transaction_archive')) {
                $query->whereIn($foreignColumn, $this->transactionIdSubquery('tb_transaction_archive', false));
            }
            $query->delete();
        }
    }

    protected function deleteHeaders(
        string $table,
        bool $includeInactive,
        bool $includeArchive,
        ?string $archiveTable,
    ): void {
        if (SchemaCache::hasTable($table)) {
            $query = DB::table($table);
            if (! $includeInactive) {
                $query->where('inactive', 0);
            }
            $query->delete();
        }

        if ($includeArchive && $archiveTable !== null && SchemaCache::hasTable($archiveTable)) {
            $query = DB::table($archiveTable);
            if (! $includeInactive) {
                $query->where('inactive', 0);
            }
            $query->delete();
        }
    }

    protected function resetRecurrenceSeries(): void
    {
        if (SchemaCache::hasTable('tb_transaction_recurrence_series')) {
            DB::table('tb_transaction_recurrence_series')->delete();
        }
    }

    protected function resetRefDailySeq(): void
    {
        if (SchemaCache::hasTable('tb_transaction_ref_daily_seq')) {
            DB::table('tb_transaction_ref_daily_seq')->delete();
        }
    }

    protected function countHeaders(string $table, bool $includeInactive): int
    {
        if (! SchemaCache::hasTable($table)) {
            return 0;
        }

        $query = DB::table($table);
        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        return (int) $query->count();
    }

    protected function countChildRows(
        string $table,
        bool $includeInactive,
        bool $includeArchive,
        ?string $archiveTable,
        string $foreignColumn = 'transaction_id',
    ): int {
        $count = 0;

        if (SchemaCache::hasTable($table) && SchemaCache::hasColumn($table, $foreignColumn)) {
            $query = DB::table($table);
            if (! $includeInactive) {
                $query->whereIn($foreignColumn, $this->transactionIdSubquery('tb_transaction', false));
            }
            $count += (int) $query->count();
        }

        if ($includeArchive && $archiveTable !== null && SchemaCache::hasTable($archiveTable) && SchemaCache::hasColumn($archiveTable, $foreignColumn)) {
            $query = DB::table($archiveTable);
            if (! $includeInactive && SchemaCache::hasTable('tb_transaction_archive')) {
                $query->whereIn($foreignColumn, $this->transactionIdSubquery('tb_transaction_archive', false));
            }
            $count += (int) $query->count();
        }

        return $count;
    }

    protected function countSatisfactions(bool $includeInactive): int
    {
        if (! SchemaCache::hasTable('tb_collection_satisfaction')) {
            return 0;
        }

        $query = DB::table('tb_collection_satisfaction');
        if (! $includeInactive) {
            $query->whereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
        }

        return (int) $query->count();
    }

    protected function countSatisfactionMedia(bool $includeInactive): int
    {
        if (! SchemaCache::hasTable('tb_collection_satisfaction') || ! SchemaCache::hasTable('tb_collection_satisfaction_media')) {
            return 0;
        }

        $query = DB::table('tb_collection_satisfaction as cs')
            ->join('tb_collection_satisfaction_media as csm', 'csm.collection_satisfaction_id', '=', 'cs.id');

        if (! $includeInactive) {
            $query->whereIn('cs.transaction_id', $this->transactionIdSubquery('tb_transaction', false));
        }

        return (int) $query->count();
    }

    protected function countLineMessageLogs(bool $includeInactive): int
    {
        if (! SchemaCache::hasTable('tb_line_message_log')) {
            return 0;
        }

        $query = DB::table('tb_line_message_log')->whereNotNull('transaction_id');
        if (! $includeInactive) {
            $query->whereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
        }

        return (int) $query->count();
    }

    protected function countCheckins(bool $includeInactive): int
    {
        if (! SchemaCache::hasTable('tb_checkin')) {
            return 0;
        }

        return (int) DB::table('tb_checkin')
            ->where(function (Builder $q) use ($includeInactive) {
                $q->whereIn('checkin_type', ['car', 'emp']);
                if (! $includeInactive) {
                    $q->orWhereIn('transaction_id', $this->transactionIdSubquery('tb_transaction', false));
                } else {
                    $q->orWhereNotNull('transaction_id');
                }
            })
            ->count();
    }

    /**
     * @return \Closure(Builder): void
     */
    protected function transactionIdSubquery(string $table, bool $includeInactive): \Closure
    {
        return function (Builder $query) use ($table, $includeInactive) {
            $query->select('id')->from($table);
            if (! $includeInactive) {
                $query->where('inactive', 0);
            }
        };
    }
}
