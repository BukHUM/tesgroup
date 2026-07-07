<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * ข้อมูลสภาพแวดล้อมแบบคงที่ (เวอร์ชัน, config) — ไม่รวม memory/disk/uptime ที่หน้าตรวจสอบระบบแสดงอยู่แล้ว
 */
class SystemEnvironmentService
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'server_os' => PHP_OS,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'database_driver' => config('database.default'),
            'database_version' => $this->databaseVersion(),
            'cache_driver' => config('cache.default'),
            'session_driver' => config('session.driver'),
            'queue_driver' => config('queue.default'),
            'app_env' => config('app.env'),
            'app_debug' => config('app.debug'),
            'app_url' => config('app.url'),
            'timezone' => config('app.timezone'),
            'locale' => config('app.locale'),
            'deploy' => app(DeployInfoService::class)->snapshot(),
        ];
    }

    private function databaseVersion(): string
    {
        try {
            return (string) (DB::select('SELECT VERSION() as version')[0]->version ?? 'Unknown');
        } catch (\Throwable) {
            return 'Unknown';
        }
    }
}
