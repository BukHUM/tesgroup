<?php

namespace App\Console\Commands;

use App\Services\DatabaseCacheRetentionService;
use Illuminate\Console\Command;

class PruneDatabaseCacheCommand extends Command
{
    protected $signature = 'cache:prune-database {--force : ล้างแม้ปิด auto prune ใน settings}';

    protected $description = 'ลบแถวหมดอายุในตาราง cache / cache_locks (เมื่อใช้ CACHE_STORE=database)';

    public function handle(DatabaseCacheRetentionService $retention): int
    {
        if (! $retention->isDatabaseDriver()) {
            $this->warn('CACHE_STORE ไม่ใช่ database — ข้าม');

            return self::SUCCESS;
        }

        $force = (bool) $this->option('force');
        $deleted = $force
            ? $retention->pruneExpired()
            : $retention->pruneIfDue(true);

        $total = $deleted['cache'] + $deleted['locks'];
        if ($total === 0) {
            $this->info('ไม่มีรายการหมดอายุที่ต้องลบ (หรือยังไม่ถึงรอบ auto prune)');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'ลบ cache หมดอายุ %d แถว, cache_locks %d แถว',
            $deleted['cache'],
            $deleted['locks']
        ));

        return self::SUCCESS;
    }
}
