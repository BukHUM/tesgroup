<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Services\TransactionUnifiedQueryService;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DatabaseExplainBaselineCommand extends Command
{
    protected $signature = 'db:explain-baseline {--write : เขียนผลลง docs/QUERY_EXPLAIN_BASELINE.md}';

    protected $description = 'รัน EXPLAIN สำหรับ query หลัก (Phase 0/6 baseline)';

    public function handle(): int
    {
        $lines = [
            '# Query EXPLAIN Baseline',
            '',
            '**สร้างเมื่อ:** '.now()->toDateTimeString(),
            '**Connection:** '.config('database.default').' / '.config('database.connections.'.config('database.default').'.database'),
            '',
        ];

        $queries = $this->queries();
        foreach ($queries as $label => $sql) {
            $lines[] = '## '.$label;
            $lines[] = '';
            $lines[] = '```sql';
            $lines[] = trim($sql);
            $lines[] = '```';
            $lines[] = '';

            try {
                $explain = DB::select('EXPLAIN '.$sql);
                $lines[] = '| id | select_type | table | type | possible_keys | key | rows | Extra |';
                $lines[] = '|----|-------------|-------|------|---------------|-----|------|-------|';
                foreach ($explain as $row) {
                    $lines[] = sprintf(
                        '| %s | %s | %s | %s | %s | %s | %s | %s |',
                        $row->id ?? '',
                        $row->select_type ?? '',
                        $row->table ?? '',
                        $row->type ?? '',
                        $row->possible_keys ?? '',
                        $row->key ?? '',
                        $row->rows ?? '',
                        $row->Extra ?? '',
                    );
                }
            } catch (\Throwable $e) {
                $lines[] = '_EXPLAIN failed: '.$e->getMessage().'_';
            }

            $lines[] = '';
        }

        $output = implode("\n", $lines);
        $this->line($output);

        if ($this->option('write')) {
            $path = base_path('docs/QUERY_EXPLAIN_BASELINE.md');
            file_put_contents($path, $output);
            $this->info('Wrote '.$path);
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function queries(): array
    {
        $from = now()->subDays(30)->toDateString();
        $to = now()->toDateString();
        $request = Request::create('/', 'GET');
        $table = app(TransactionUnifiedQueryService::class)->resolveIndexTable($request, $from, $to);

        $out = [
            'transaction_index_recent' => "SELECT t.id, t.doc_date, t.hospital_id FROM {$table} t
                WHERE t.inactive = 0 AND t.doc_date BETWEEN '{$from}' AND '{$to}'
                ORDER BY t.doc_date DESC LIMIT 15",

            'transaction_dtl_by_tx' => 'SELECT d.id, d.qr_id FROM tb_transaction_dtl d
                WHERE d.transaction_id = 1 AND d.inactive = 0 AND d.delete_at IS NULL',

            'transaction_worker_by_tx' => 'SELECT w.user_id FROM tb_transaction_worker w
                WHERE w.transaction_id = 1 AND w.inactive = 0',
        ];

        if (SchemaCache::hasTable('tb_hospital_email')) {
            $out['hospital_primary_email'] = "SELECT h.id FROM tb_hospital h
                WHERE EXISTS (
                    SELECT 1 FROM tb_hospital_email e
                    WHERE e.hospital_id = h.id AND e.inactive = 0 AND e.label = 'primary'
                ) LIMIT 10";
        }

        if (SchemaCache::hasTable('tb_hospital_contract_worker')) {
            $out['hospital_contract_workers'] = 'SELECT w.user_id FROM tb_hospital_contract_worker w
                WHERE w.contract_id = 1 AND w.inactive = 0';
        }

        return $out;
    }
}
