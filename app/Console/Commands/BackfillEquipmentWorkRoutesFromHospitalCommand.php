<?php

namespace App\Console\Commands;

use App\Services\EquipmentWorkRouteService;
use Illuminate\Console\Command;

/**
 * เติม pivot สายงานจากโรงพยาบาล สำหรับอุปกรณ์/ถังที่ยังไม่ได้ติ๊กผูกสาย
 *
 * php artisan equipment:backfill-work-routes-from-hospital
 */
class BackfillEquipmentWorkRoutesFromHospitalCommand extends Command
{
    protected $signature = 'equipment:backfill-work-routes-from-hospital';

    protected $description = 'Sync equipment/tank work-route pivots from linked hospital when pivot is empty';

    public function handle(EquipmentWorkRouteService $service): int
    {
        $result = $service->backfillMissingPivotsFromHospital();

        $this->info(sprintf(
            'backfill work routes: synced %d · skipped %d',
            $result['synced'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
