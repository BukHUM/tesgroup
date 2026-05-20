<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TransactionArchiveService
{
    /** Retries for MySQL deadlocks / lock wait (see DB::transaction $attempts). */
    public const TRANSACTION_ATTEMPTS = 8;

    private static ?bool $hasTransactionTable = null;

    private static ?bool $hasTransactionArchiveTable = null;

    private static function transactionTableExists(): bool
    {
        if (self::$hasTransactionTable === null) {
            self::$hasTransactionTable = Schema::hasTable('tb_transaction');
        }

        return self::$hasTransactionTable;
    }

    private static function transactionArchiveTableExists(): bool
    {
        if (self::$hasTransactionArchiveTable === null) {
            self::$hasTransactionArchiveTable = Schema::hasTable('tb_transaction_archive');
        }

        return self::$hasTransactionArchiveTable;
    }

    /**
     * Archive up to $batchSize rows in one DB transaction. Call repeatedly until done=true.
     *
     * @return array{moved: int, done: bool}
     */
    public function archiveNextBatch(Carbon $cutoffDate, int $batchSize): array
    {
        if (! self::transactionArchiveTableExists()) {
            throw new \RuntimeException('Archive tables are missing. Run migrations.');
        }

        $cutoff = $cutoffDate->format('Y-m-d');

        $ids = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->whereNotNull('time_out')
            ->where('doc_date', '<', $cutoff)
            ->orderBy('id')
            ->limit($batchSize)
            ->pluck('id');

        if ($ids->isEmpty()) {
            return ['moved' => 0, 'done' => true];
        }

        $idList = $ids->map(fn (int|string $id) => (int) $id)->values()->all();

        DB::transaction(function () use ($idList): void {
            $placeholders = implode(',', array_fill(0, count($idList), '?'));

            DB::statement(
                "INSERT INTO tb_transaction_archive SELECT * FROM tb_transaction WHERE id IN ({$placeholders})",
                $idList
            );
            DB::statement(
                "INSERT INTO tb_transaction_dtl_archive SELECT * FROM tb_transaction_dtl WHERE transaction_id IN ({$placeholders})",
                $idList
            );
            DB::statement(
                "INSERT INTO tb_transaction_sign_archive SELECT * FROM tb_transaction_sign WHERE transaction_id IN ({$placeholders})",
                $idList
            );

            if (Schema::hasTable('tb_transaction_emp_archive')) {
                DB::statement(
                    "INSERT INTO tb_transaction_emp_archive SELECT * FROM tb_transaction_emp WHERE tn_id IN ({$placeholders})",
                    $idList
                );
                DB::delete(
                    'DELETE FROM tb_transaction_emp WHERE tn_id IN ('.$placeholders.')',
                    $idList
                );
            }

            DB::delete('DELETE FROM tb_transaction_sign WHERE transaction_id IN ('.$placeholders.')', $idList);
            DB::delete('DELETE FROM tb_transaction_dtl WHERE transaction_id IN ('.$placeholders.')', $idList);
            DB::delete('DELETE FROM tb_transaction WHERE id IN ('.$placeholders.')', $idList);
        }, self::TRANSACTION_ATTEMPTS);

        return ['moved' => $ids->count(), 'done' => false];
    }

    /**
     * Move completed transactions whose doc_date is strictly before the cutoff from live tables into *_archive tables.
     *
     * @return array{ moved_transactions: int, batches: int }
     */
    public function archiveBefore(Carbon $cutoffDate, int $batchSize = 120): array
    {
        $moved = 0;
        $batches = 0;

        while (true) {
            $r = $this->archiveNextBatch($cutoffDate, $batchSize);
            $moved += $r['moved'];
            if ($r['moved'] > 0) {
                $batches++;
            }
            if ($r['done']) {
                break;
            }
        }

        return ['moved_transactions' => $moved, 'batches' => $batches];
    }

    public function countCandidates(Carbon $cutoffDate): int
    {
        return $this->countCandidatesForCutoffs(['_single' => $cutoffDate])['_single'] ?? 0;
    }

    /**
     * นับจำนวนรายการ archive ได้หลาย cutoff ในคำสั่งเดียว
     *
     * @param  array<string, Carbon>  $cutoffs
     * @return array<string, int>
     */
    public function countCandidatesForCutoffs(array $cutoffs): array
    {
        $keys = array_keys($cutoffs);
        $zeroed = array_fill_keys($keys, 0);

        if ($cutoffs === [] || ! self::transactionTableExists()) {
            return $zeroed;
        }

        $parts = [];
        $bindings = [];
        foreach ($cutoffs as $key => $cutoffDate) {
            $parts[] = 'SUM(CASE WHEN doc_date < ? THEN 1 ELSE 0 END) as `'.$key.'`';
            $bindings[] = $cutoffDate->format('Y-m-d');
        }

        $row = DB::table('tb_transaction')
            ->where('inactive', 0)
            ->whereNotNull('time_out')
            ->selectRaw(implode(', ', $parts), $bindings)
            ->first();

        $result = [];
        foreach ($keys as $key) {
            $result[$key] = (int) ($row->{$key} ?? 0);
        }

        return $result;
    }
}
