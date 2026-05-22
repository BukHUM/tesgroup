<?php

namespace App\Console\Commands;

use App\Services\TrackTileInstallService;
use Illuminate\Console\Command;

class GenerateTrackTilesCommand extends Command
{
    protected $signature = 'track:generate-tiles
                            {--demo : สร้าง tile พื้นหลังชั่วคราว (ไม่ใช่แผนที่ OSM จริง) ไม่ต้องใช้ Docker}
                            {--docker : สร้างจากข้อมูล OSM ผ่าน Docker + Tilemaker (แนะนำ production)}
                            {--bbox= : minLng,minLat,maxLng,maxLat ทับค่า TRACK_TILES_BBOX}
                            {--force : สร้างใหม่ทับไฟล์เดิม (โหมด Docker)}';

    protected $description = 'สร้าง tile ใน public/tiles/ (--demo หรือ --docker) — มีไฟล์สำเร็จรูปแล้วใช้ track:install-tiles แทน';

    public function handle(TrackTileInstallService $installer): int
    {
        $bbox = $this->option('bbox');
        $useDemo = (bool) $this->option('demo');
        $useDocker = (bool) $this->option('docker');

        if (! $useDemo && ! $useDocker) {
            if ($installer->dockerAvailable()) {
                $useDocker = true;
            } else {
                $this->warn('ไม่พบ Docker — จะสร้างโหมด --demo (พื้นหลังชั่วคราว) แทน');
                $this->warn('แผนที่ OSM จริงโดยไม่ใช้ Docker: export จาก MobAC แล้ว php artisan track:install-tiles <path>');
                $this->warn('หรือใช้ Docker: php artisan track:generate-tiles --docker');
                $useDemo = true;
            }
        }

        $installer->ensureBlankTile();

        if ($useDemo) {
            return $this->runDemo($installer, $bbox);
        }

        return $this->runDocker($installer, $bbox, (bool) $this->option('force'));
    }

    private function runDemo(TrackTileInstallService $installer, ?string $bbox): int
    {
        $this->info('สร้าง demo tiles ใน public/tiles/ …');
        $box = $installer->parseBbox($bbox);
        $this->line(sprintf(
            'bbox: %.4f,%.4f → %.4f,%.4f | zoom %d–%d',
            $box['min_lng'],
            $box['min_lat'],
            $box['max_lng'],
            $box['max_lat'],
            config('line.track.tiles_zoom_min'),
            config('line.track.tiles_zoom_max')
        ));

        $result = $installer->generateDemoTiles($bbox);
        file_put_contents($installer->tilesRoot().'/.demo', 'placeholder — run track:generate-tiles --docker for OSM');

        $this->table(['รายการ', 'จำนวน'], [
            ['สร้างใหม่', $result['created']],
            ['ข้าม (มีไฟล์แล้ว)', $result['skipped']],
            ['รวมใน bbox', $result['total']],
        ]);

        $this->newLine();
        $this->warn('โหมด demo: ใช้ทดสอบระบบ local tiles / ไม่ใช่แผนที่ถนนจริง');
        $this->printNextSteps();

        return self::SUCCESS;
    }

    private function runDocker(TrackTileInstallService $installer, ?string $bbox, bool $force): int
    {
        $this->info('สร้าง OSM tiles ผ่าน Docker (อาจใช้เวลานาน + ดาวน์โหลด thailand.osm.pbf) …');

        $result = $installer->runDockerPipeline($bbox, $force);

        if ($result['output'] !== '') {
            $this->line($result['output']);
        }

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        file_put_contents($installer->tilesRoot().'/.osm-tiles', now()->toIso8601String());
        @unlink($installer->tilesRoot().'/.demo');

        $this->info($result['message']);
        $this->printStatus($installer);
        $this->printNextSteps();

        return self::SUCCESS;
    }

    private function printStatus(TrackTileInstallService $installer): void
    {
        $status = $installer->status();
        $this->line('ไฟล์ PNG: '.$status['png_count'].' | zoom: '.implode(', ', $status['zoom_levels']));
    }

    private function printNextSteps(): void
    {
        $this->newLine();
        $this->info('ขั้นถัดไป:');
        $this->line('  1. ตั้ง .env → TRACK_USE_LOCAL_TILES=true');
        $this->line('  2. php artisan config:clear');
        $this->line('  3. ทดสอบ /tiles/10/.../....png และหน้า /track/{token}');
        $this->line('  4. php artisan track:tiles-status');
    }
}
