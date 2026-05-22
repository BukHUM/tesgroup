<?php

namespace App\Console\Commands;

use App\Services\TrackTileInstallService;
use Illuminate\Console\Command;

class TrackTilesStatusCommand extends Command
{
    protected $signature = 'track:tiles-status';

    protected $description = 'ตรวจสอบไฟล์ tile ใน public/tiles/ และการตั้งค่า TRACK_USE_LOCAL_TILES';

    public function handle(TrackTileInstallService $installer): int
    {
        $status = $installer->status();
        $useLocal = (bool) config('line.track.use_local_tiles');

        $this->table(['รายการ', 'ค่า'], [
            ['TRACK_USE_LOCAL_TILES', $useLocal ? 'true' : 'false'],
            ['TRACK_TILES_BBOX', config('line.track.tiles_bbox')],
            ['zoom', config('line.track.tiles_zoom_min').'–'.config('line.track.tiles_zoom_max')],
            ['ไฟล์ PNG ใน public/tiles', (string) $status['png_count']],
            ['ระดับ zoom ที่มี', $status['zoom_levels'] === [] ? '—' : implode(', ', $status['zoom_levels'])],
            ['โหมดชุด tile', $status['mode'] ?? '—'],
            ['พร้อมใช้ local tiles', $status['ready'] ? 'ใช่' : 'ยังไม่พอ'],
        ]);

        if ($useLocal && ! $status['ready']) {
            $this->newLine();
            $this->warn('ตั้ง TRACK_USE_LOCAL_TILES=true แต่ยังไม่มี tile — รัน:');
            $this->line('  php artisan track:generate-tiles --docker');
            $this->line('  หรือ php artisan track:generate-tiles --demo (ทดสอบชั่วคราว)');

            return self::FAILURE;
        }

        if (! $useLocal) {
            $this->line('');
            $this->comment('ตอนนี้ยังดึงแผนที่จาก OSM ออนไลน์ — ตั้ง TRACK_USE_LOCAL_TILES=true หลัง generate tiles');
        }

        return self::SUCCESS;
    }
}
