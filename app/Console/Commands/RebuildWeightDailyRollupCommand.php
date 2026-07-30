<?php

namespace App\Console\Commands;

use App\Services\Reports\CollectionWeightReportService;
use App\Support\SchemaCache;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Rebuild tb_report_weight_daily rollup for collection weight summary (date-only filters).
 */
class RebuildWeightDailyRollupCommand extends Command
{
    protected $signature = 'reports:rebuild-weight-daily
                            {--from= : Start date Y-m-d (default: 90 days ago)}
                            {--to= : End date Y-m-d (default: today)}';

    protected $description = 'Rebuild daily weight summary rollup table for fast broad-range reports';

    public function handle(CollectionWeightReportService $weights): int
    {
        if (! SchemaCache::hasTable('tb_report_weight_daily')) {
            $this->error('Table tb_report_weight_daily does not exist. Run migrations first.');

            return self::FAILURE;
        }

        $to = Carbon::parse($this->option('to') ?: now()->toDateString())->toDateString();
        $from = Carbon::parse($this->option('from') ?: now()->subDays(90)->toDateString())->toDateString();
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $this->info("Rebuilding rollup {$from} → {$to}");

        $cursor = Carbon::parse($from)->startOfDay();
        $end = Carbon::parse($to)->startOfDay();
        $days = 0;

        while ($cursor->lte($end)) {
            $day = $cursor->toDateString();
            DB::table('tb_report_weight_daily')->where('doc_date', $day)->delete();

            $request = Request::create('/', 'GET', [
                'date_from' => $day,
                'date_to' => $day,
                'mode' => CollectionWeightReportService::MODE_SUMMARY,
            ]);
            $result = $weights->build($request, paginate: false);

            $now = now();
            $rows = [];
            foreach ($result['rows'] as $row) {
                $rows[] = [
                    'doc_date' => $day,
                    'hospital_id' => $row->hospital_id ?: null,
                    'route_parent_zone_id' => $row->route_parent_zone_id ?: null,
                    'waste_type_id' => $row->waste_type_id ?: null,
                    'route_code' => $row->route_code,
                    'hospital_code' => $row->hospital_code,
                    'hospital_name' => $row->hospital_name,
                    'waste_name' => $row->waste_name,
                    'tank_weight' => $row->tank_weight,
                    'waste_weight' => $row->waste_weight,
                    'total_weight' => $row->total_weight,
                    'txn_count' => $row->txn_count,
                    'tank_count' => $row->tank_count,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($rows !== []) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('tb_report_weight_daily')->insert($chunk);
                }
            }

            $days++;
            $cursor->addDay();
        }

        $this->info("Done. Processed {$days} day(s).");

        return self::SUCCESS;
    }
}
