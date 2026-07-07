<?php

namespace App\Services;

use App\Support\SchemaCache;

use Illuminate\Support\Facades\DB;

class TransactionWorkerBackfillService
{
    /** @var list<string> */
    private const TX_TABLES = ['tb_transaction', 'tb_transaction_archive'];

    /**
     * @return array{
     *   tables: list<string>,
     *   existing_links: int,
     *   transactions_with_personnel: int,
     *   would_insert: int
     * }
     */
    public function preview(): array
    {
        if (! SchemaCache::hasTable('tb_transaction_worker')) {
            return [
                'tables' => [],
                'existing_links' => 0,
                'transactions_with_personnel' => 0,
                'would_insert' => 0,
            ];
        }

        $existing = (int) DB::table('tb_transaction_worker')->where('inactive', 0)->count();
        $tables = $this->sourceTables();
        $txWithPersonnel = 0;
        $wouldInsert = 0;

        foreach ($tables as $table) {
            foreach ($this->personnelRowsFromTable($table) as $inserts) {
                if ($inserts === []) {
                    continue;
                }
                $txWithPersonnel++;
                $wouldInsert += count($inserts);
            }
        }

        return [
            'tables' => $tables,
            'existing_links' => $existing,
            'transactions_with_personnel' => $txWithPersonnel,
            'would_insert' => $wouldInsert,
        ];
    }

    /**
     * @return array{inserted: int, tables: list<string>}
     */
    public function backfill(bool $onlyMissing = true): array
    {
        if (! SchemaCache::hasTable('tb_transaction_worker')) {
            return ['inserted' => 0, 'tables' => []];
        }

        $tables = $this->sourceTables();
        $inserted = 0;
        $now = now();

        foreach ($tables as $table) {
            foreach ($this->personnelRowsFromTable($table) as $txId => $inserts) {
                if ($inserts === []) {
                    continue;
                }

                if ($onlyMissing) {
                    $hasAny = DB::table('tb_transaction_worker')
                        ->where('transaction_id', $txId)
                        ->where('inactive', 0)
                        ->exists();
                    if ($hasAny) {
                        continue;
                    }
                } else {
                    DB::table('tb_transaction_worker')->where('transaction_id', $txId)->delete();
                }

                foreach (array_chunk($inserts, 100) as $chunk) {
                    DB::table('tb_transaction_worker')->insertOrIgnore($chunk);
                    $inserted += count($chunk);
                }
            }
        }

        return ['inserted' => $inserted, 'tables' => $tables];
    }

    /**
     * @return list<string>
     */
    private function sourceTables(): array
    {
        $tables = [];
        foreach (self::TX_TABLES as $table) {
            if (! SchemaCache::hasTable($table)) {
                continue;
            }
            if (! SchemaCache::hasColumn($table, 'driver_id')) {
                continue;
            }
            $tables[] = $table;
        }

        return $tables;
    }

    /**
     * @return \Generator<int, list<array<string, mixed>>>
     */
    private function personnelRowsFromTable(string $table): \Generator
    {
        $cols = ['id', 'driver_id'];
        foreach (range(1, 5) as $n) {
            $col = 'worker_id'.$n;
            if (SchemaCache::hasColumn($table, $col)) {
                $cols[] = $col;
            }
        }

        $now = now();
        foreach (DB::table($table)->select($cols)->orderBy('id')->cursor() as $row) {
            $txId = (int) $row->id;
            $inserts = [];

            $driverId = (int) ($row->driver_id ?? 0);
            if ($driverId > 0) {
                $inserts[] = $this->row($txId, $driverId, 'driver', 1, $now);
            }

            foreach (range(1, 5) as $seq) {
                $col = 'worker_id'.$seq;
                if (! property_exists($row, $col)) {
                    continue;
                }
                $uid = (int) ($row->{$col} ?? 0);
                if ($uid > 0) {
                    $inserts[] = $this->row($txId, $uid, 'worker', $seq, $now);
                }
            }

            yield $txId => $inserts;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $transactionId, int $userId, string $role, int $seq, $now): array
    {
        return [
            'transaction_id' => $transactionId,
            'user_id' => $userId,
            'role' => $role,
            'seq' => $seq,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
