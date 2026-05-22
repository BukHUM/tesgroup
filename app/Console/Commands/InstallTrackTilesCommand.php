<?php

namespace App\Console\Commands;

use App\Services\TrackTileInstallService;
use Illuminate\Console\Command;

class InstallTrackTilesCommand extends Command
{
    protected $signature = 'track:install-tiles
                            {source? : path ในเครื่อง — ไม่ใส่ = ใช้ storage/tiles-import/ ในโปรเจกต์}
                            {--force : ทับไฟล์เดิมใน public/tiles}';

    protected $description = 'คัดลอก tile จากในโปรเจกต์ (storage/tiles-import) ไป public/tiles';

    public function handle(TrackTileInstallService $installer): int
    {
        $source = $this->argument('source') ?? $installer->importInboxPath();

        if (! is_string($source) || $source === '') {
            $this->error('ระบุ path โฟลเดอร์หรือ .zip');

            return self::FAILURE;
        }

        $resolved = realpath($source) ?: $source;
        if (! file_exists($resolved)) {
            File::ensureDirectoryExists($installer->importInboxPath());
            $this->error('ไม่พบแหล่ง tile: '.$source);
            $this->printInboxHelp($installer);

            return self::FAILURE;
        }

        $preStatus = $installer->status();
        if ($preStatus['ready'] && ! $this->option('force')) {
            $this->warn('public/tiles/ มี tile อยู่แล้ว ('.$preStatus['png_count'].' ไฟล์, โหมด: '.($preStatus['mode'] ?? '—').')');
            if (! $this->confirm('ติดตั้งทับจาก storage/tiles-import ต่อไหม?', false)) {
                $this->info('ข้าม — ตั้ง TRACK_USE_LOCAL_TILES=true แล้วทดสอบ /track ได้เลย');

                return self::SUCCESS;
            }
        }

        $resolved = realpath($resolved) ?: $resolved;
        if ($resolved === false) {
            $this->error('ไม่พบ path: '.$source);

            return self::FAILURE;
        }

        $this->info('ติดตั้ง tiles จาก: '.$resolved);

        try {
            $result = $installer->installFromArchiveOrDirectory(
                $resolved,
                (bool) $this->option('force')
            );
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            $inbox = $installer->importInboxPath();
            $pngInInbox = count(glob($inbox.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*.png'));
            if ($pngInInbox === 0) {
                $this->line('');
                $this->warn('ใน storage/tiles-import ยังไม่มีไฟล์ .png (มีแค่ README / .gitkeep)');
            }
            $this->printInboxHelp($installer);

            return self::FAILURE;
        }

        file_put_contents($installer->tilesRoot().'/.osm-tiles', now()->toIso8601String());
        @unlink($installer->tilesRoot().'/.demo');

        $this->table(['รายการ', 'จำนวน'], [
            ['คัดลอก', $result['copied']],
            ['ข้าม', $result['skipped']],
        ]);

        $installer->ensureBlankTile();
        $status = $installer->status();
        $this->line('รวม PNG ใน public/tiles: '.$status['png_count']);

        if (! $status['ready']) {
            $this->warn('จำนวนไฟล์ยังน้อย — ตรวจโครงสร้างว่าเป็น {z}/{x}/{y}.png');

            return self::FAILURE;
        }

        $this->info('พร้อมใช้ TRACK_USE_LOCAL_TILES=true');

        return self::SUCCESS;
    }

    private function printInboxHelp(TrackTileInstallService $installer): void
    {
        $this->line('');
        $this->info('วางไฟล์ในโปรเจกต์ แล้วรัน: php artisan track:install-tiles');
        $this->line('  โฟลเดอร์รับไฟล์: '.$installer->importInboxPath());
        $this->line('  โครงสร้าง: 10/512/384.png  (zoom/x/y.png)');
        $this->line('  หรือวาง .zip ที่แตกแล้วมีโครงเดียวกัน');
        $this->line('');
        $this->line('ถ้ามี tile ใน public/tiles/ แล้ว → ไม่ต้อง install — แค่ TRACK_USE_LOCAL_TILES=true');
        $this->line('สร้าง demo ทดสอบ: php artisan track:generate-tiles --demo');
    }
}
