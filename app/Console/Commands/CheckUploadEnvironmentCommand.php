<?php

namespace App\Console\Commands;

use App\Services\UserAvatarProcessor;
use Illuminate\Console\Command;

class CheckUploadEnvironmentCommand extends Command
{
    protected $signature = 'system:check-upload';

    protected $description = 'ตรวจสอบความพร้อมอัปโหลดรูปพนักงาน (GD, storage, .env) สำหรับ production/staging';

    public function handle(): int
    {
        $this->info('ตรวจสอบสภาพแวดล้อมอัปโหลดรูปพนักงาน');
        $this->newLine();

        $this->table(
            ['รายการ', 'ค่า'],
            [
                ['APP_ENV', config('app.env')],
                ['APP_URL', config('app.url')],
                ['FILESYSTEM_DISK', config('filesystems.default')],
                ['CACHE_STORE (.env)', env('CACHE_STORE') ?? env('CACHE_DRIVER') ?? '(ไม่ได้ตั้ง)'],
                ['cache.default (รันจริง)', config('cache.default')],
                ['SESSION_DRIVER', config('session.driver')],
                ['upload_max_filesize', ini_get('upload_max_filesize') ?: '-'],
                ['post_max_size', ini_get('post_max_size') ?: '-'],
                ['memory_limit', ini_get('memory_limit') ?: '-'],
            ]
        );

        $diag = UserAvatarProcessor::diagnoseEnvironment();
        $issues = $diag['issues'];
        $recommendations = $diag['recommendations'];

        $this->line('GD: '.(extension_loaded('gd') ? 'เปิด' : 'ปิด'));
        $this->line('Imagick: '.(class_exists(\Imagick::class) ? 'เปิด (ย่อรูปใหญ่อัตโนมัติได้ดี)' : 'ไม่มี'));
        $this->newLine();

        if ($recommendations !== []) {
            $this->warn('คำแนะนำ:');
            foreach ($recommendations as $tip) {
                $this->line('  - '.$tip);
            }
            $this->newLine();
        }

        $envCache = strtolower((string) (env('CACHE_STORE') ?? env('CACHE_DRIVER') ?? ''));
        $activeCache = strtolower((string) config('cache.default'));
        if ($envCache !== '' && $envCache !== $activeCache) {
            $issues[] = "CACHE ใน .env ({$envCache}) ไม่ตรง config ที่รัน ({$activeCache}) — รัน php artisan config:clear";
        }
        if ($activeCache === 'file' && ! is_writable(storage_path('framework/cache/data'))) {
            $issues[] = 'storage/framework/cache/data เขียนไม่ได้ (หรือใช้ CACHE_STORE=database แทน file)';
        }

        if ($issues === []) {
            $this->info('ผ่าน: พร้อมอัปโหลดรูปพนักงาน (ย่อพิกเซล + บีบอัดอัตโนมัติ)');

            return self::SUCCESS;
        }

        $this->error('พบปัญหา '.count($issues).' รายการ:');
        foreach ($issues as $issue) {
            $this->line('  - '.$issue);
        }

        return self::FAILURE;
    }
}
