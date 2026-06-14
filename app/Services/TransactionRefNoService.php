<?php

namespace App\Services;

use App\Models\Transaction;
use App\Support\TransactionRefNo;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransactionRefNoService
{
    /**
     * Assign TN-yymmddxxxx when ref_no is empty.
     */
    public function assignIfEmpty(Transaction $transaction): string
    {
        if (trim((string) ($transaction->ref_no ?? '')) !== '') {
            return (string) $transaction->ref_no;
        }

        return $this->assign($transaction);
    }

    public function assign(Transaction $transaction): string
    {
        $docDate = Carbon::parse($transaction->doc_date)->startOfDay();
        $refNo = $this->reserveNextRefNo($docDate);

        $transaction->forceFill(['ref_no' => $refNo])->saveQuietly();

        return $refNo;
    }

    public function reserveNextRefNo(CarbonInterface $docDate): string
    {
        return DB::transaction(function () use ($docDate) {
            $dateKey = $docDate->toDateString();
            $seq = $this->nextSequenceLocked($dateKey, $docDate);
            $refNo = TransactionRefNo::build($docDate, $seq);

            if ($this->refNoExists($refNo)) {
                throw new RuntimeException("Generated ref_no already exists: {$refNo}");
            }

            return $refNo;
        });
    }

    /**
     * @return array{updated: int, skipped: int, dates: int}
     */
    public function backfillTable(string $table, bool $dryRun = false, ?int $limit = null): array
    {
        $result = ['updated' => 0, 'skipped' => 0, 'dates' => 0];

        $dateQuery = DB::table($table)
            ->where(function ($q) {
                $q->whereNull('ref_no')->orWhere('ref_no', '');
            })
            ->select('doc_date')
            ->distinct()
            ->orderBy('doc_date');

        if ($limit !== null) {
            $dateQuery->limit($limit);
        }

        $dates = $dateQuery->pluck('doc_date');

        foreach ($dates as $docDate) {
            $result['dates']++;
            $day = Carbon::parse($docDate)->startOfDay();
            $prefix = TransactionRefNo::datePrefix($day);

            $existingMax = $this->maxSequenceInTable($table, $prefix);

            $seq = max($existingMax, $this->readSequenceCounter($day->toDateString()));

            $rows = DB::table($table)
                ->where('doc_date', $docDate)
                ->where(function ($q) {
                    $q->whereNull('ref_no')->orWhere('ref_no', '');
                })
                ->orderBy('id')
                ->get(['id']);

            foreach ($rows as $row) {
                $seq++;
                if ($seq > TransactionRefNo::MAX_SEQ) {
                    throw new RuntimeException(
                        "Daily sequence exceeded for {$day->toDateString()} in {$table}"
                    );
                }

                $refNo = TransactionRefNo::build($day, $seq);

                if ($dryRun) {
                    $result['updated']++;

                    continue;
                }

                DB::table($table)->where('id', $row->id)->update(['ref_no' => $refNo]);
                $result['updated']++;
            }

            if (! $dryRun && $seq > $existingMax) {
                $this->writeSequenceCounter($day->toDateString(), $seq);
            }
        }

        return $result;
    }

    /**
     * @return array{live: array<string, int>, archive: array<string, int>}
     */
    public function backfillAll(bool $dryRun = false): array
    {
        return [
            'live' => $this->backfillTable('tb_transaction', $dryRun),
            'archive' => DB::getSchemaBuilder()->hasTable('tb_transaction_archive')
                ? $this->backfillTable('tb_transaction_archive', $dryRun)
                : ['updated' => 0, 'skipped' => 0, 'dates' => 0],
        ];
    }

    private function nextSequenceLocked(string $dateKey, CarbonInterface $docDate): int
    {
        $row = DB::table('tb_transaction_ref_daily_seq')
            ->where('seq_date', $dateKey)
            ->lockForUpdate()
            ->first();

        if ($row === null) {
            $fromRefs = $this->maxSequenceFromRefs($docDate);
            $initial = max($fromRefs, 0);

            DB::table('tb_transaction_ref_daily_seq')->insert([
                'seq_date' => $dateKey,
                'last_seq' => $initial,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $next = $initial + 1;
            DB::table('tb_transaction_ref_daily_seq')
                ->where('seq_date', $dateKey)
                ->update(['last_seq' => $next, 'updated_at' => now()]);

            return $next;
        }

        $next = (int) $row->last_seq + 1;
        if ($next > TransactionRefNo::MAX_SEQ) {
            throw new RuntimeException("Daily ref_no sequence full for {$dateKey}");
        }

        DB::table('tb_transaction_ref_daily_seq')
            ->where('seq_date', $dateKey)
            ->update(['last_seq' => $next, 'updated_at' => now()]);

        return $next;
    }

    private function maxSequenceFromRefs(CarbonInterface $docDate): int
    {
        $prefix = TransactionRefNo::datePrefix($docDate);

        $liveMax = $this->maxSequenceInTable('tb_transaction', $prefix);

        $archiveMax = 0;
        if (DB::getSchemaBuilder()->hasTable('tb_transaction_archive')) {
            $archiveMax = $this->maxSequenceInTable('tb_transaction_archive', $prefix);
        }

        return max($liveMax, $archiveMax, $this->readSequenceCounter($docDate->toDateString()));
    }

    private function maxSequenceInTable(string $table, string $prefix): int
    {
        $legacyMax = (int) DB::table($table)
            ->where('ref_no', 'like', $prefix.'%')
            ->whereRaw('ref_no REGEXP ?', ['^TN-[0-9]{11}$'])
            ->selectRaw('COALESCE(MAX(CAST(RIGHT(ref_no, 5) AS UNSIGNED)), 0) as max_seq')
            ->value('max_seq');

        $currentMax = (int) DB::table($table)
            ->where('ref_no', 'like', $prefix.'%')
            ->whereRaw('ref_no REGEXP ?', ['^TN-[0-9]{10}$'])
            ->selectRaw('COALESCE(MAX(CAST(RIGHT(ref_no, 4) AS UNSIGNED)), 0) as max_seq')
            ->value('max_seq');

        return max($legacyMax, $currentMax);
    }

    private function readSequenceCounter(string $dateKey): int
    {
        $value = DB::table('tb_transaction_ref_daily_seq')
            ->where('seq_date', $dateKey)
            ->value('last_seq');

        return $value !== null ? (int) $value : 0;
    }

    private function writeSequenceCounter(string $dateKey, int $lastSeq): void
    {
        DB::table('tb_transaction_ref_daily_seq')->updateOrInsert(
            ['seq_date' => $dateKey],
            ['last_seq' => $lastSeq, 'updated_at' => now(), 'created_at' => now()]
        );
    }

    private function refNoExists(string $refNo): bool
    {
        if (DB::table('tb_transaction')->where('ref_no', $refNo)->exists()) {
            return true;
        }

        if (DB::getSchemaBuilder()->hasTable('tb_transaction_archive')) {
            return DB::table('tb_transaction_archive')->where('ref_no', $refNo)->exists();
        }

        return false;
    }
}
