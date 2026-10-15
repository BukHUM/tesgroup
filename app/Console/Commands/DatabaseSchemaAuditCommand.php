<?php

namespace App\Console\Commands;

use App\Services\DatabaseSchemaAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class DatabaseSchemaAuditCommand extends Command
{
    protected $signature = 'db:schema-audit
                            {--json : แสดงผลเป็น JSON}
                            {--fail-on-error : exit 1 ถ้ามี error (orphan FK)}
                            {--write= : บันทึก markdown ไปยัง path เช่น docs/DATABASE_SCHEMA_AUDIT_BASELINE.md}';

    protected $description = 'ตรวจความสมบูรณ์ข้อมูลก่อน migration schema (Phase 0/1)';

    public function handle(DatabaseSchemaAuditService $audit): int
    {
        $checks = $audit->run();
        $blocking = $audit->hasBlockingIssues($checks);

        if ($this->option('json')) {
            $this->line(json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $blocking && $this->option('fail-on-error') ? self::FAILURE : self::SUCCESS;
        }

        $this->info('Database schema audit — '.now()->toDateTimeString());
        $this->line('Connection: '.config('database.default').' / '.config('database.connections.'.config('database.default').'.database'));
        $this->newLine();

        $rows = [];
        foreach ($checks as $check) {
            $status = match ($check['severity']) {
                'ok' => '<fg=green>OK</>',
                'warning' => '<fg=yellow>WARN</>',
                'error' => '<fg=red>FAIL</>',
                default => '<fg=gray>SKIP</>',
            };
            $rows[] = [
                $status,
                $check['label'],
                (string) $check['count'],
                $check['detail'] ?? '',
            ];
        }

        $this->table(['Status', 'Check', 'Count', 'Detail'], $rows);

        if ($blocking) {
            $this->newLine();
            $this->error('พบปัญหา blocking (orphan FK) — แก้ข้อมูลก่อนรัน migration FK');
            $this->line('ดูแผน: docs/PLAN_DATABASE_SCHEMA_MIGRATION.md Phase 1');
        } else {
            $this->newLine();
            $missingFk = collect($checks)->contains(
                fn (array $check): bool => str_starts_with($check['key'], 'fk_present_')
                    && $check['severity'] === 'warning'
            );
            if ($missingFk) {
                $this->info('ไม่พบ orphan blocking — พร้อมรัน migration Foreign Key (Phase 1)');
            } else {
                $this->info('ไม่พบ orphan blocking — Phase 1 FK ครบแล้วบน connection นี้');
            }
        }

        $writePath = $this->option('write');
        if ($writePath !== null && $writePath !== '') {
            $full = base_path($writePath);
            File::ensureDirectoryExists(dirname($full));
            File::put($full, $this->toMarkdown($checks, $blocking));
            $this->info("บันทึกรายงาน: {$writePath}");
        }

        if ($blocking && $this->option('fail-on-error')) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array{key: string, label: string, count: int, severity: string, detail: ?string}>  $checks
     */
    private function toMarkdown(array $checks, bool $blocking): string
    {
        $db = config('database.connections.'.config('database.default').'.database');
        $lines = [
            '# Database Schema Audit — Baseline',
            '',
            '**สร้างอัตโนมัติ:** `php artisan db:schema-audit --write=docs/DATABASE_SCHEMA_AUDIT_BASELINE.md`',
            '',
            '| รายการ | ค่า |',
            '|--------|-----|',
            '| วันที่ | '.now()->toDateTimeString().' |',
            '| Database | `'.$db.'` |',
            '| Blocking issues | '.($blocking ? 'ใช่ — แก้ก่อน FK' : 'ไม่ — พร้อม Phase 1 FK').' |',
            '',
            '## ผลการตรวจ',
            '',
            '| Severity | Check | Count | Detail |',
            '|----------|-------|------:|--------|',
        ];

        foreach ($checks as $check) {
            $detail = str_replace('|', '\\|', (string) ($check['detail'] ?? ''));
            $lines[] = sprintf(
                '| %s | %s | %d | %s |',
                $check['severity'],
                $check['label'],
                $check['count'],
                $detail
            );
        }

        $lines[] = '';
        $lines[] = '## ขั้นตอนถัดไป';
        $lines[] = '';
        if ($blocking) {
            $lines[] = '1. แก้ orphan records ตามรายการ FAIL';
            $lines[] = '2. รัน `php artisan db:schema-audit` อีกครั้งจนไม่มี FAIL';
        }
        $lines[] = '- รัน `php artisan migrate --force` หลัง migration Phase 1';
        $lines[] = '- อ้างอิง [`PLAN_DATABASE_SCHEMA_MIGRATION.md`](./PLAN_DATABASE_SCHEMA_MIGRATION.md)';
        $lines[] = '';

        return implode("\n", $lines);
    }
}
