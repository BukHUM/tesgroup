<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class CheckPendingMigrationsCommand extends Command
{
    protected $signature = 'migrate:check-pending
                            {--fail-on-destructive : คืน exit code 1 ถ้ามี migration ใหม่ที่มีคำสั่งทำลายข้อมูล}';

    protected $description = 'แสดง migration ที่ยังไม่รัน และเตือนถ้ามี drop/truncate/delete ใน up()';

    /** @var list<string> */
    private const DESTRUCTIVE_PATTERNS = [
        'Schema::dropIfExists',
        'Schema::drop(',
        '->dropColumn',
        'truncate(',
        '->delete()',
        'DB::statement(\'TRUNCATE',
        'DB::statement("TRUNCATE',
    ];

    public function handle(): int
    {
        $ran = collect($this->getMigrationRepository()->getRan());
        $path = database_path('migrations');
        $files = File::glob($path.'/*.php') ?: [];

        $pending = [];
        $destructive = [];

        foreach ($files as $file) {
            $name = pathinfo($file, PATHINFO_FILENAME);
            if ($ran->contains($name)) {
                continue;
            }

            $pending[] = $name;
            $content = File::get($file);
            $up = $this->extractUpMethod($content);

            foreach (self::DESTRUCTIVE_PATTERNS as $pattern) {
                if (str_contains($up, $pattern)) {
                    $destructive[$name][] = $pattern;
                }
            }
        }

        if ($pending === []) {
            $this->info('ไม่มี migration รอรัน — ฐานข้อมูลตรงกับโค้ดแล้ว');

            return self::SUCCESS;
        }

        $this->warn('มี migration รอรัน '.count($pending).' ไฟล์:');
        foreach ($pending as $name) {
            $flag = isset($destructive[$name]) ? ' <fg=red>[ทำลายข้อมูล]</>' : '';
            $this->line('  - '.$name.$flag);
        }

        if ($destructive !== []) {
            $this->newLine();
            $this->error('คำเตือน: migration ด้านล่างอาจลบตาราง/ข้อมูล — สำรอง DB ก่อน migrate --force');
            foreach ($destructive as $name => $patterns) {
                $this->line('  '.$name.': '.implode(', ', array_unique($patterns)));
            }

            if ($this->option('fail-on-destructive')) {
                return self::FAILURE;
            }
        } else {
            $this->newLine();
            $this->info('ไม่พบคำสั่ง drop/truncate ที่ชัดเจนใน migration ใหม่ — ปลอดภัยขึ้นสำหรับ migrate --force');
            $this->line('แนะนำ: สำรอง DB ก่อนเสมอ → php artisan migrate --force');
        }

        return self::SUCCESS;
    }

    protected function extractUpMethod(string $content): string
    {
        if (! preg_match('/function\s+up\s*\([^)]*\)\s*:\s*\w+\s*\{(.*)/s', $content, $m)
            && ! preg_match('/function\s+up\s*\([^)]*\)\s*\{(.*)/s', $content, $m)) {
            return $content;
        }

        $body = $m[1];
        $depth = 1;
        $len = strlen($body);
        $end = 0;

        for ($i = 0; $i < $len; $i++) {
            $char = $body[$i];
            if ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;
                if ($depth === 0) {
                    $end = $i;
                    break;
                }
            }
        }

        return substr($body, 0, $end);
    }

    protected function getMigrationRepository(): \Illuminate\Database\Migrations\MigrationRepositoryInterface
    {
        return app('migration.repository');
    }
}
