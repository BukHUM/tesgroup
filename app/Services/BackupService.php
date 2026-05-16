<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class BackupService
{
    public const TYPE_DATABASE = 'database';

    public const TYPE_FILES = 'files';

    public const TYPE_ALL = 'all';

    private const BACKUP_DIR = 'backups';

    private const SQL_NAME = 'database.sql';

    private const MAX_VIEW_BYTES = 512000;

    private const DUMP_CHUNK_SIZE = 50;

    /** Max bytes per column loaded into PHP (larger values truncated in SQL). */
    private const MAX_CELL_BYTES = 262144;

    private const FILENAME_PATTERN = '/^backup_(database|files|all)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.zip$/';

    private const JOB_CACHE_TTL_SECONDS = 7200;

    /**
     * @return array{success: bool, message: string, job_id?: string, total_steps?: int, steps?: list<array{label: string}>, progress?: int}
     */
    public function startCreateJob(string $type, string $comment, int $userId): array
    {
        $this->raiseBackupLimits();

        if (! in_array($type, [self::TYPE_DATABASE, self::TYPE_FILES, self::TYPE_ALL], true)) {
            return ['success' => false, 'message' => 'ประเภทสำรองข้อมูลไม่ถูกต้อง'];
        }

        if (! class_exists(ZipArchive::class)) {
            return ['success' => false, 'message' => 'เซิร์ฟเวอร์ไม่รองรับ ZipArchive กรุณาเปิด extension zip ใน PHP'];
        }

        $this->ensureBackupDirectory();

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "backup_{$type}_{$timestamp}.zip";
        $steps = $this->planCreateSteps($type);

        $jobId = (string) Str::uuid();
        $job = [
            'id' => $jobId,
            'user_id' => $userId,
            'type' => $type,
            'comment' => trim($comment),
            'filename' => $filename,
            'zip_path' => $this->absolutePath($filename),
            'temp_sql_path' => null,
            'php_sql_header_written' => false,
            'step_index' => 0,
            'steps' => $steps,
            'status' => 'running',
        ];

        $this->putJob($jobId, $job);

        return [
            'success' => true,
            'message' => 'เริ่มสำรองข้อมูล',
            'job_id' => $jobId,
            'total_steps' => count($steps),
            'steps' => array_map(fn (array $s) => ['label' => $s['label']], $steps),
            'progress' => 0,
        ];
    }

    /**
     * @return array{success: bool, message: string, progress?: int, done?: bool, filename?: string, current_step?: string}
     */
    public function runCreateJobStep(string $jobId, int $userId): array
    {
        $this->raiseBackupLimits();

        $job = $this->getJob($jobId);
        if ($job === null) {
            return ['success' => false, 'message' => 'ไม่พบงานสำรองข้อมูล หรือหมดอายุแล้ว', 'done' => true];
        }

        if ((int) ($job['user_id'] ?? 0) !== $userId) {
            return ['success' => false, 'message' => 'ไม่มีสิทธิ์ดำเนินการนี้', 'done' => true];
        }

        $steps = $job['steps'] ?? [];
        $index = (int) ($job['step_index'] ?? 0);

        if ($index >= count($steps)) {
            return [
                'success' => true,
                'message' => 'สร้างสำรองข้อมูลเรียบร้อยแล้ว',
                'progress' => 100,
                'done' => true,
                'filename' => $job['filename'] ?? null,
            ];
        }

        $step = $steps[$index];
        $label = $step['label'] ?? 'กำลังดำเนินการ';

        try {
            $this->executeCreateStep($job, $step);
        } catch (\Throwable $e) {
            $this->failJob($job);
            $this->forgetJob($jobId);

            return [
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: '.$e->getMessage(),
                'progress' => $this->stepProgress($index, count($steps)),
                'done' => true,
                'current_step' => $label,
            ];
        }

        $job['step_index'] = $index + 1;
        $this->putJob($jobId, $job);

        $done = $job['step_index'] >= count($steps);
        $progress = $this->stepProgress($job['step_index'], count($steps));

        if ($done) {
            $this->forgetJob($jobId);

            return [
                'success' => true,
                'message' => 'สร้างสำรองข้อมูลเรียบร้อยแล้ว',
                'progress' => 100,
                'done' => true,
                'filename' => $job['filename'],
                'current_step' => $label,
            ];
        }

        $nextLabel = $steps[$job['step_index']]['label'] ?? 'ถัดไป';

        return [
            'success' => true,
            'message' => $label.' — เสร็จแล้ว · ถัดไป: '.$nextLabel,
            'progress' => $progress,
            'done' => false,
            'current_step' => $label,
        ];
    }

    /**
     * @return array{success: bool, message: string, filename?: string}
     */
    public function create(string $type, string $comment = ''): array
    {
        if (! in_array($type, [self::TYPE_DATABASE, self::TYPE_FILES, self::TYPE_ALL], true)) {
            return ['success' => false, 'message' => 'ประเภทสำรองข้อมูลไม่ถูกต้อง'];
        }

        if (! class_exists(ZipArchive::class)) {
            return ['success' => false, 'message' => 'เซิร์ฟเวอร์ไม่รองรับ ZipArchive กรุณาเปิด extension zip ใน PHP'];
        }

        $this->ensureBackupDirectory();

        $timestamp = now()->format('Y-m-d_H-i-s');
        $filename = "backup_{$type}_{$timestamp}.zip";
        $zipPath = $this->absolutePath($filename);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ['success' => false, 'message' => 'ไม่สามารถสร้างไฟล์ zip ได้'];
        }

        $tempSql = null;

        try {
            if ($type === self::TYPE_DATABASE || $type === self::TYPE_ALL) {
                $tempSql = $this->createDatabaseDump();
                if ($tempSql === null) {
                    $zip->close();
                    @unlink($zipPath);

                    return ['success' => false, 'message' => 'สร้างสำรองฐานข้อมูลไม่สำเร็จ'];
                }
                $zip->addFile($tempSql, self::SQL_NAME);
            }

            if ($type === self::TYPE_FILES || $type === self::TYPE_ALL) {
                $this->addProjectFilesToZip($zip);
            }

            $zip->close();
        } finally {
            if ($tempSql && is_file($tempSql)) {
                @unlink($tempSql);
            }
        }

        if (! is_file($zipPath) || filesize($zipPath) === 0) {
            @unlink($zipPath);

            return ['success' => false, 'message' => 'ไฟล์สำรองข้อมูลว่างเปล่า'];
        }

        $this->writeMeta($filename, [
            'type' => $type,
            'title' => $this->typeTitle($type).' - '.now()->format('d/m/Y H:i'),
            'comment' => trim($comment),
            'created_at' => now()->toIso8601String(),
            'status' => 'ready',
        ]);

        return [
            'success' => true,
            'message' => 'สร้างสำรองข้อมูลเรียบร้อยแล้ว',
            'filename' => $filename,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        if (! Storage::exists(self::BACKUP_DIR)) {
            return [];
        }

        return collect(Storage::files(self::BACKUP_DIR))
            ->filter(fn (string $path) => str_ends_with(strtolower($path), '.zip'))
            ->map(fn (string $path) => $this->mapBackupFile(basename($path)))
            ->filter()
            ->sortByDesc('created_at')
            ->values()
            ->all();
    }

    public function delete(string $filename): bool
    {
        if (! $this->isValidFilename($filename)) {
            return false;
        }

        $path = self::BACKUP_DIR.'/'.$filename;
        $metaPath = self::BACKUP_DIR.'/'.$filename.'.meta.json';

        $deleted = Storage::exists($path) && Storage::delete($path);

        if (Storage::exists($metaPath)) {
            Storage::delete($metaPath);
        }

        return $deleted;
    }

    public function downloadPath(string $filename): ?string
    {
        if (! $this->isValidFilename($filename) || ! Storage::exists(self::BACKUP_DIR.'/'.$filename)) {
            return null;
        }

        return Storage::path(self::BACKUP_DIR.'/'.$filename);
    }

    /**
     * @return array{success: bool, message?: string, tree?: array}
     */
    public function getContentsTree(string $filename): array
    {
        if (! $this->isValidFilename($filename)) {
            return ['success' => false, 'message' => 'ชื่อไฟล์ไม่ถูกต้อง'];
        }

        $path = $this->absolutePath($filename);
        if (! is_file($path)) {
            return ['success' => false, 'message' => 'ไม่พบไฟล์สำรองข้อมูล'];
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['success' => false, 'message' => 'เปิดไฟล์ zip ไม่ได้'];
        }

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (! $stat || str_ends_with($stat['name'], '/')) {
                continue;
            }
            $entries[] = [
                'path' => str_replace('\\', '/', $stat['name']),
                'size' => (int) ($stat['size'] ?? 0),
                'compressed_size' => (int) ($stat['comp_size'] ?? 0),
            ];
        }
        $zip->close();

        return [
            'success' => true,
            'tree' => $this->buildTree($entries),
            'filename' => $filename,
            'meta' => $this->readMeta($filename),
        ];
    }

    /**
     * @return array{success: bool, message?: string, content?: string, truncated?: bool, path?: string}
     */
    public function getFileContent(string $filename, string $innerPath): array
    {
        if (! $this->isValidFilename($filename)) {
            return ['success' => false, 'message' => 'ชื่อไฟล์ไม่ถูกต้อง'];
        }

        $innerPath = $this->sanitizeInnerPath($innerPath);
        if ($innerPath === '') {
            return ['success' => false, 'message' => 'พาธไฟล์ไม่ถูกต้อง'];
        }

        $path = $this->absolutePath($filename);
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return ['success' => false, 'message' => 'เปิดไฟล์ zip ไม่ได้'];
        }

        $index = $zip->locateName($innerPath, ZipArchive::FL_NOCASE);
        if ($index === false) {
            $zip->close();

            return ['success' => false, 'message' => 'ไม่พบไฟล์ในแพ็กสำรอง'];
        }

        $stat = $zip->statIndex($index);
        $size = (int) ($stat['size'] ?? 0);

        if (! $this->isPreviewable($innerPath)) {
            $zip->close();

            return ['success' => false, 'message' => 'ไฟล์ประเภทนี้ไม่รองรับการแสดงตัวอย่าง'];
        }

        $maxPreview = self::MAX_VIEW_BYTES;
        $truncated = $size > $maxPreview;

        if ($truncated) {
            $stream = $zip->getStreamIndex($index);
            $content = $stream ? (string) fread($stream, $maxPreview) : false;
            if (is_resource($stream)) {
                fclose($stream);
            }
        } else {
            $content = $zip->getFromIndex($index);
        }

        $zip->close();

        if ($content === false) {
            return ['success' => false, 'message' => 'อ่านไฟล์ไม่สำเร็จ'];
        }

        return [
            'success' => true,
            'path' => $innerPath,
            'content' => $content,
            'truncated' => $truncated,
            'size' => $size,
        ];
    }

    public function isValidFilename(string $filename): bool
    {
        return (bool) preg_match(self::FILENAME_PATTERN, $filename);
    }

    private function mapBackupFile(string $filename): ?array
    {
        if (! preg_match('/^backup_(database|files|all)_(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})\.zip$/', $filename, $m)) {
            return null;
        }

        $path = self::BACKUP_DIR.'/'.$filename;
        $meta = $this->readMeta($filename);
        $type = $meta['type'] ?? $m[1];
        $created = isset($meta['created_at'])
            ? Carbon::parse($meta['created_at'])
            : $this->timestampFromName($m[2]);

        return [
            'name' => $filename,
            'path' => $path,
            'type' => $type,
            'type_label' => $this->typeLabel($type),
            'title' => $meta['title'] ?? ($this->typeTitle($type).' - '.$created->format('d/m/Y H:i')),
            'comment' => $meta['comment'] ?? '',
            'status' => $meta['status'] ?? 'ready',
            'status_label' => 'พร้อมใช้งาน',
            'size' => Storage::size($path),
            'created_at' => $created->timestamp,
            'created_at_formatted' => $created->format('d/m/Y H:i'),
        ];
    }

    private function timestampFromName(string $part): Carbon
    {
        return Carbon::createFromFormat('Y-m-d_H-i-s', $part) ?: now();
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_DATABASE => 'ฐานข้อมูล',
            self::TYPE_FILES => 'ไฟล์ระบบ',
            self::TYPE_ALL => 'ทั้งหมด',
            default => $type,
        };
    }

    private function typeTitle(string $type): string
    {
        return match ($type) {
            self::TYPE_DATABASE => 'สำรองข้อมูลฐานข้อมูล',
            self::TYPE_FILES => 'สำรองข้อมูลไฟล์ระบบ',
            self::TYPE_ALL => 'สำรองข้อมูลทั้งหมด',
            default => 'สำรองข้อมูล',
        };
    }

    private function ensureBackupDirectory(): void
    {
        if (! Storage::exists(self::BACKUP_DIR)) {
            Storage::makeDirectory(self::BACKUP_DIR);
        }
    }

    private function absolutePath(string $filename): string
    {
        return Storage::path(self::BACKUP_DIR.'/'.$filename);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function writeMeta(string $filename, array $meta): void
    {
        Storage::put(
            self::BACKUP_DIR.'/'.$filename.'.meta.json',
            json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function readMeta(string $filename): array
    {
        $metaPath = self::BACKUP_DIR.'/'.$filename.'.meta.json';
        if (! Storage::exists($metaPath)) {
            return [];
        }

        $decoded = json_decode(Storage::get($metaPath), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function raiseBackupLimits(): void
    {
        @set_time_limit(600);
        @ini_set('memory_limit', '768M');
    }

    private function createDatabaseDump(): ?string
    {
        $this->raiseBackupLimits();

        $temp = tempnam(sys_get_temp_dir(), 'tes_db_');
        if ($temp === false) {
            return null;
        }

        $sqlFile = $temp.'.sql';
        @unlink($temp);

        if ($this->dumpWithMysqldump($sqlFile) || $this->dumpWithPhp($sqlFile)) {
            return is_file($sqlFile) && filesize($sqlFile) > 0 ? $sqlFile : null;
        }

        @unlink($sqlFile);

        return null;
    }

    private function dumpWithMysqldump(string $outputFile): bool
    {
        $mysqldump = $this->findMysqldump();
        if ($mysqldump === null) {
            return false;
        }

        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');

        $command = sprintf(
            '%s --host=%s --port=%s --user=%s %s %s > %s',
            escapeshellarg($mysqldump),
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            $password !== '' && $password !== null ? '--password='.escapeshellarg($password) : '',
            escapeshellarg($database),
            escapeshellarg($outputFile)
        );

        if (! function_exists('exec') || ! is_callable('exec')) {
            return false;
        }

        exec($command, $output, $returnCode);

        return $returnCode === 0 && is_file($outputFile) && filesize($outputFile) > 0;
    }

    private function canUseMysqldump(): bool
    {
        return $this->findMysqldump() !== null;
    }

    private function findMysqldump(): ?string
    {
        $custom = config('backup.mysqldump_path') ?? env('BACKUP_MYSQLDUMP_PATH');
        if (is_string($custom) && $custom !== '' && $this->safeIsFile($custom)) {
            return $custom;
        }

        if ($this->commandExists('mysqldump')) {
            return 'mysqldump';
        }

        foreach (['/usr/bin/mysqldump', '/usr/local/bin/mysqldump', 'C:\\xampp\\mysql\\bin\\mysqldump.exe'] as $bin) {
            if ($this->safeIsFile($bin)) {
                return $bin;
            }
        }

        return null;
    }

    private function commandExists(string $command): bool
    {
        if (! function_exists('exec') || ! is_callable('exec')) {
            return false;
        }

        $check = PHP_OS_FAMILY === 'Windows'
            ? 'where '.escapeshellarg($command).' 2>nul'
            : 'command -v '.escapeshellarg($command).' 2>/dev/null';

        exec($check, $output, $code);

        return $code === 0 && $output !== [];
    }

    /**
     * Avoid open_basedir warnings when probing paths outside the web root (e.g. /usr/bin).
     */
    private function safeIsFile(string $path): bool
    {
        if ($path === '' || str_contains($path, "\0")) {
            return false;
        }

        if (! $this->pathAllowedByOpenBasedir($path)) {
            return false;
        }

        set_error_handler(static fn () => true, E_WARNING);
        try {
            return is_file($path);
        } catch (\Throwable) {
            return false;
        } finally {
            restore_error_handler();
        }
    }

    private function pathAllowedByOpenBasedir(string $path): bool
    {
        $basedir = (string) ini_get('open_basedir');
        if ($basedir === '') {
            return true;
        }

        $normalized = str_replace('\\', '/', $path);
        $separator = PHP_OS_FAMILY === 'Windows' ? ';' : ':';

        foreach (explode($separator, $basedir) as $root) {
            $root = rtrim(str_replace('\\', '/', $root), '/');
            if ($root === '') {
                continue;
            }
            if ($normalized === $root || str_starts_with($normalized, $root.'/')) {
                return true;
            }
        }

        return false;
    }

    private function dumpWithPhp(string $outputFile): bool
    {
        try {
            File::put(
                $outputFile,
                "-- TES Group Database Backup\n"
                .'-- Generated: '.now()->toDateTimeString()."\n\n"
                ."SET FOREIGN_KEY_CHECKS=0;\n\n"
            );

            foreach ($this->listTableNames() as $tableName) {
                $this->appendTableDumpToFile($outputFile, $tableName);
            }

            File::append($outputFile, "SET FOREIGN_KEY_CHECKS=1;\n");

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function addProjectFilesToZip(ZipArchive $zip): void
    {
        $base = base_path();

        foreach ($this->projectDirectories() as $dir) {
            $full = $base.DIRECTORY_SEPARATOR.$dir;
            if (! is_dir($full)) {
                continue;
            }
            $this->addDirectoryToZip($zip, $full, $dir);
        }

        foreach ($this->projectRootFiles() as $file) {
            $full = $base.DIRECTORY_SEPARATOR.$file;
            if (is_file($full)) {
                $zip->addFile($full, $file);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function projectDirectories(): array
    {
        return ['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes'];
    }

    /**
     * @return list<string>
     */
    private function projectRootFiles(): array
    {
        return ['artisan', 'composer.json', 'composer.lock'];
    }

    private function addDirectoryToZip(ZipArchive $zip, string $directory, string $zipPrefix): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $pathname = $file->getPathname();
            $relative = $zipPrefix.'/'.substr($pathname, strlen($directory) + 1);
            $relative = str_replace('\\', '/', $relative);

            if ($this->shouldSkipPath($relative)) {
                if ($file->isDir()) {
                    $iterator->next();
                }

                continue;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir(rtrim($relative, '/').'/');
            } elseif ($file->isFile()) {
                $zip->addFile($pathname, $relative);
            }
        }
    }

    private function shouldSkipPath(string $relative): bool
    {
        $skip = [
            'vendor/',
            'node_modules/',
            'storage/app/backups/',
            'storage/logs/',
            'storage/framework/cache/',
            'storage/framework/sessions/',
            'storage/framework/views/',
            '.git/',
        ];

        foreach ($skip as $prefix) {
            if (str_contains($relative, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<array{id: string, label: string, payload?: array<string, string>}>
     */
    private function planCreateSteps(string $type): array
    {
        $steps = [
            ['id' => 'prepare', 'label' => 'เตรียมระบบสำรองข้อมูล'],
        ];

        if ($this->typeNeedsDatabase($type)) {
            if ($this->canUseMysqldump()) {
                $steps[] = ['id' => 'dump_database', 'label' => 'ส่งออกฐานข้อมูล (mysqldump)'];
            } else {
                foreach ($this->listTableNames() as $tableName) {
                    $steps[] = [
                        'id' => 'dump_table',
                        'label' => "ส่งออกตาราง {$tableName}",
                        'payload' => ['table' => $tableName],
                    ];
                }
                $steps[] = ['id' => 'attach_sql', 'label' => 'บีบอัดไฟล์ฐานข้อมูล'];
            }
        }

        if ($this->typeNeedsFiles($type)) {
            foreach ($this->projectDirectories() as $dir) {
                if (is_dir(base_path($dir))) {
                    $steps[] = [
                        'id' => 'zip_directory',
                        'label' => "บีบอัดโฟลเดอร์ {$dir}",
                        'payload' => ['dir' => $dir],
                    ];
                }
            }
            $steps[] = ['id' => 'zip_root_files', 'label' => 'บีบอัดไฟล์โปรเจกต์หลัก'];
        }

        $steps[] = ['id' => 'finalize', 'label' => 'บันทึกและตรวจสอบไฟล์สำรอง'];

        return $steps;
    }

    /**
     * @param  array<string, mixed>  $job
     * @param  array{id: string, label: string, payload?: array<string, string>}  $step
     */
    private function executeCreateStep(array &$job, array $step): void
    {
        $id = $step['id'];
        $payload = $step['payload'] ?? [];

        match ($id) {
            'prepare' => $this->stepPrepare($job),
            'dump_database' => $this->stepDumpDatabase($job),
            'dump_table' => $this->stepDumpTable($job, (string) ($payload['table'] ?? '')),
            'attach_sql' => $this->stepAttachSql($job),
            'zip_directory' => $this->stepZipDirectory($job, (string) ($payload['dir'] ?? '')),
            'zip_root_files' => $this->stepZipRootFiles($job),
            'finalize' => $this->stepFinalize($job),
            default => throw new \RuntimeException('ขั้นตอนไม่รู้จัก'),
        };
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepPrepare(array &$job): void
    {
        $zipPath = $job['zip_path'];
        if (is_file($zipPath)) {
            @unlink($zipPath);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('ไม่สามารถสร้างไฟล์ zip ได้');
        }
        $zip->addFromString('README.txt', 'TES Group backup in progress...');
        $zip->close();

        if ($this->typeNeedsDatabase($job['type']) && ! $this->canUseMysqldump()) {
            $temp = tempnam(sys_get_temp_dir(), 'tes_db_');
            if ($temp === false) {
                throw new \RuntimeException('สร้างไฟล์ชั่วคราวไม่ได้');
            }
            $sqlFile = $temp.'.sql';
            @unlink($temp);
            File::put($sqlFile, "-- TES Group Database Backup\n-- Generated: ".now()->toDateTimeString()."\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $job['temp_sql_path'] = $sqlFile;
            $job['php_sql_header_written'] = true;
        }
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepDumpDatabase(array &$job): void
    {
        $tempSql = $this->createDatabaseDump();
        if ($tempSql === null) {
            throw new \RuntimeException('สร้างสำรองฐานข้อมูลไม่สำเร็จ');
        }

        try {
            $zip = $this->openJobZip($job);
            $zip->addFile($tempSql, self::SQL_NAME);
            $zip->close();
        } finally {
            @unlink($tempSql);
        }
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepDumpTable(array &$job, string $tableName): void
    {
        if ($tableName === '') {
            throw new \RuntimeException('ชื่อตารางไม่ถูกต้อง');
        }

        $sqlPath = $job['temp_sql_path'] ?? null;
        if (! is_string($sqlPath) || ! is_file($sqlPath)) {
            throw new \RuntimeException('ไม่พบไฟล์ SQL ชั่วคราว');
        }

        $this->appendTableDumpToFile($sqlPath, $tableName);
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepAttachSql(array &$job): void
    {
        $sqlPath = $job['temp_sql_path'] ?? null;
        if (! is_string($sqlPath) || ! is_file($sqlPath)) {
            throw new \RuntimeException('ไม่พบไฟล์ SQL ชั่วคราว');
        }

        File::append($sqlPath, "\nSET FOREIGN_KEY_CHECKS=1;\n");

        try {
            $zip = $this->openJobZip($job);
            $zip->addFile($sqlPath, self::SQL_NAME);
            $zip->close();
        } finally {
            @unlink($sqlPath);
            $job['temp_sql_path'] = null;
        }
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepZipDirectory(array &$job, string $dir): void
    {
        if ($dir === '' || ! is_dir(base_path($dir))) {
            return;
        }

        $zip = $this->openJobZip($job);
        $this->addDirectoryToZip($zip, base_path($dir), $dir);
        $zip->close();
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepZipRootFiles(array &$job): void
    {
        $zip = $this->openJobZip($job);
        foreach ($this->projectRootFiles() as $file) {
            $full = base_path($file);
            if (is_file($full)) {
                $zip->addFile($full, $file);
            }
        }
        $zip->close();
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function stepFinalize(array &$job): void
    {
        $zipPath = $job['zip_path'];
        $zip = $this->openJobZip($job);
        $zip->deleteName('README.txt');
        $zip->close();

        if (! is_file($zipPath) || filesize($zipPath) === 0) {
            throw new \RuntimeException('ไฟล์สำรองข้อมูลว่างเปล่า');
        }

        $filename = $job['filename'];
        $type = $job['type'];

        $this->writeMeta($filename, [
            'type' => $type,
            'title' => $this->typeTitle($type).' - '.now()->format('d/m/Y H:i'),
            'comment' => $job['comment'] ?? '',
            'created_at' => now()->toIso8601String(),
            'status' => 'ready',
        ]);
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function openJobZip(array $job): ZipArchive
    {
        $zip = new ZipArchive;
        $path = $job['zip_path'];
        $flags = is_file($path) ? 0 : ZipArchive::CREATE;

        if ($zip->open($path, $flags) !== true) {
            throw new \RuntimeException('เปิดไฟล์ zip ไม่ได้');
        }

        return $zip;
    }

    private function appendTableDumpToFile(string $sqlPath, string $tableName): void
    {
        $handle = fopen($sqlPath, 'ab');
        if ($handle === false) {
            throw new \RuntimeException('เขียนไฟล์ SQL ไม่ได้');
        }

        try {
            $escaped = str_replace('`', '``', $tableName);
            $create = DB::selectOne('SHOW CREATE TABLE `'.$escaped.'`');

            fwrite($handle, "DROP TABLE IF EXISTS `{$escaped}`;\n");
            fwrite($handle, ($create->{'Create Table'} ?? '').";\n\n");

            $this->streamTableDataToFile($handle, $tableName);

            fwrite($handle, "\n");
        } finally {
            fclose($handle);
            gc_collect_cycles();
        }
    }

    /**
     * @param  resource  $handle
     */
    private function streamTableDataToFile($handle, string $tableName): void
    {
        if ($this->isStructureOnlyTable($tableName)) {
            fwrite($handle, "-- Data omitted for large log table `{$tableName}`\n");

            return;
        }

        $escaped = str_replace('`', '``', $tableName);
        $select = $this->buildTableSelectSql($tableName);
        $sql = "SELECT {$select} FROM `{$escaped}`";

        $orderColumn = $this->tableOrderColumn($tableName);
        if ($orderColumn !== null) {
            $orderEscaped = str_replace('`', '``', $orderColumn);
            $sql .= " ORDER BY `{$orderEscaped}`";
        }

        $pdo = DB::connection()->getPdo();
        $useBuffered = true;

        if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $useBuffered = (bool) $pdo->getAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        }

        try {
            $stmt = $pdo->query($sql);
            if ($stmt === false) {
                throw new \RuntimeException("ไม่สามารถอ่านข้อมูลตาราง {$tableName}");
            }

            $rowCount = 0;
            while ($row = $stmt->fetch(\PDO::FETCH_OBJ)) {
                fwrite($handle, $this->buildInsertLine($tableName, $row));
                unset($row);
                $rowCount++;
                if ($rowCount % 200 === 0) {
                    gc_collect_cycles();
                }
            }
            $stmt->closeCursor();
        } finally {
            if ($pdo->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'mysql') {
                $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $useBuffered);
            }
        }
    }

    private function buildTableSelectSql(string $tableName): string
    {
        $escaped = str_replace('`', '``', $tableName);
        $columns = DB::select("SHOW COLUMNS FROM `{$escaped}`");
        $parts = [];
        $max = self::MAX_CELL_BYTES;

        foreach ($columns as $col) {
            $name = (string) $col->Field;
            $nameEscaped = str_replace('`', '``', $name);
            $type = strtoupper((string) $col->Type);

            $isNumeric = (bool) preg_match('/^(tiny|small|medium|big)?int\b|(decimal|numeric)|float|double|real|bit\b/', $type);
            $isDate = (bool) preg_match('/^(date|time|year|timestamp|datetime)/', $type);
            $isLarge = ! $isNumeric && ! $isDate;

            if ($isLarge) {
                $parts[] = "IF(IFNULL(OCTET_LENGTH(`{$nameEscaped}`), 0) > {$max}, CONCAT('[TRUNCATED ', IFNULL(OCTET_LENGTH(`{$nameEscaped}`), 0), ' bytes]'), `{$nameEscaped}`) AS `{$nameEscaped}`";
            } else {
                $parts[] = "`{$nameEscaped}`";
            }
        }

        return $parts === [] ? '*' : implode(', ', $parts);
    }

    private function isStructureOnlyTable(string $tableName): bool
    {
        static $skip = null;

        if ($skip === null) {
            $configured = (string) env(
                'BACKUP_STRUCTURE_ONLY_TABLES',
                'telescope_entries,telescope_entries_tags,telescope_monitoring,tb_audit_logs'
            );
            $skip = array_flip(array_filter(array_map('trim', explode(',', $configured))));
        }

        if (isset($skip[$tableName])) {
            return true;
        }

        return str_starts_with($tableName, 'telescope_');
    }

    private function buildInsertLine(string $tableName, object $row): string
    {
        $values = [];
        foreach ((array) $row as $value) {
            $values[] = $this->formatSqlValue($value);
        }

        $columns = implode('`, `', array_keys((array) $row));

        return "INSERT INTO `{$tableName}` (`{$columns}`) VALUES (".implode(', ', $values).");\n";
    }

    private function formatSqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_resource($value)) {
            return 'NULL';
        }

        $string = (string) $value;
        if (strlen($string) > self::MAX_CELL_BYTES) {
            $string = '[TRUNCATED '.strlen($string).' bytes]';
        }

        return "'".str_replace(["\\", "'"], ["\\\\", "''"], $string)."'";
    }

    private function tableOrderColumn(string $tableName): ?string
    {
        static $cache = [];

        if (array_key_exists($tableName, $cache)) {
            return $cache[$tableName];
        }

        $database = config('database.connections.mysql.database');
        $primary = DB::selectOne(
            'SELECT COLUMN_NAME AS Column_name
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
             ORDER BY ORDINAL_POSITION
             LIMIT 1',
            [$database, $tableName, 'PRIMARY']
        );
        if ($primary !== null && isset($primary->Column_name)) {
            return $cache[$tableName] = (string) $primary->Column_name;
        }

        foreach (['id', 'ID'] as $candidate) {
            if (Schema::hasColumn($tableName, $candidate)) {
                return $cache[$tableName] = $candidate;
            }
        }

        return $cache[$tableName] = null;
    }

    /**
     * @return list<string>
     */
    private function listTableNames(): array
    {
        $database = config('database.connections.mysql.database');
        $key = 'Tables_in_'.$database;

        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($table) => $table->{$key} ?? null)
            ->filter(fn ($name) => is_string($name) && $name !== '')
            ->values()
            ->all();
    }

    private function typeNeedsDatabase(string $type): bool
    {
        return $type === self::TYPE_DATABASE || $type === self::TYPE_ALL;
    }

    private function typeNeedsFiles(string $type): bool
    {
        return $type === self::TYPE_FILES || $type === self::TYPE_ALL;
    }

    private function stepProgress(int $completedSteps, int $totalSteps): int
    {
        if ($totalSteps <= 0) {
            return 100;
        }

        return (int) min(100, round(($completedSteps / $totalSteps) * 100));
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function failJob(array $job): void
    {
        if (! empty($job['zip_path']) && is_file($job['zip_path'])) {
            @unlink($job['zip_path']);
        }
        if (! empty($job['temp_sql_path']) && is_file($job['temp_sql_path'])) {
            @unlink($job['temp_sql_path']);
        }
        if (! empty($job['filename'])) {
            $meta = self::BACKUP_DIR.'/'.$job['filename'].'.meta.json';
            if (Storage::exists($meta)) {
                Storage::delete($meta);
            }
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getJob(string $jobId): ?array
    {
        $job = Cache::get($this->jobCacheKey($jobId));

        return is_array($job) ? $job : null;
    }

    /**
     * @param  array<string, mixed>  $job
     */
    private function putJob(string $jobId, array $job): void
    {
        Cache::put($this->jobCacheKey($jobId), $job, self::JOB_CACHE_TTL_SECONDS);
    }

    private function forgetJob(string $jobId): void
    {
        Cache::forget($this->jobCacheKey($jobId));
    }

    private function jobCacheKey(string $jobId): string
    {
        return 'backup_create_job_'.$jobId;
    }

    /**
     * @param  list<array{path: string, size: int, compressed_size: int}>  $entries
     * @return array{name: string, type: string, path: string, children?: array, size?: int, compressed_size?: int}
     */
    private function buildTree(array $entries): array
    {
        $root = ['name' => '', 'type' => 'folder', 'path' => '', 'children' => []];

        foreach ($entries as $entry) {
            $parts = array_values(array_filter(
                explode('/', str_replace('\\', '/', $entry['path'])),
                fn (string $part) => $part !== ''
            ));

            if ($parts === []) {
                continue;
            }

            $this->insertTreePath($root, $parts, $entry, '');
        }

        $this->sortTree($root);

        return $root;
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $parts
     * @param  array{path: string, size: int, compressed_size: int}  $entry
     */
    private function insertTreePath(array &$node, array $parts, array $entry, string $prefix): void
    {
        if (! isset($node['children']) || ! is_array($node['children'])) {
            $node['children'] = [];
        }

        $part = $parts[0];
        $remaining = array_slice($parts, 1);
        $currentPath = $prefix === '' ? $part : $prefix.'/'.$part;

        if ($remaining === []) {
            $node['children'][] = [
                'name' => $part,
                'type' => 'file',
                'path' => $currentPath,
                'size' => $entry['size'],
                'compressed_size' => $entry['compressed_size'],
            ];

            return;
        }

        $childIndex = null;
        foreach ($node['children'] as $idx => $child) {
            if (($child['name'] ?? '') === $part) {
                $childIndex = $idx;
                break;
            }
        }

        if ($childIndex === null) {
            $node['children'][] = [
                'name' => $part,
                'type' => 'folder',
                'path' => $currentPath,
                'children' => [],
            ];
            $childIndex = count($node['children']) - 1;
        } elseif (($node['children'][$childIndex]['type'] ?? '') === 'file') {
            $node['children'][$childIndex] = [
                'name' => $part,
                'type' => 'folder',
                'path' => $currentPath,
                'children' => [],
            ];
        } elseif (! isset($node['children'][$childIndex]['children'])
            || ! is_array($node['children'][$childIndex]['children'])) {
            $node['children'][$childIndex]['children'] = [];
        }

        $this->insertTreePath($node['children'][$childIndex], $remaining, $entry, $currentPath);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function sortTree(array &$node): void
    {
        if (! isset($node['children']) || ! is_array($node['children'])) {
            return;
        }

        usort($node['children'], function ($a, $b) {
            if (($a['type'] ?? '') === ($b['type'] ?? '')) {
                return strcasecmp($a['name'] ?? '', $b['name'] ?? '');
            }

            return ($a['type'] ?? '') === 'folder' ? -1 : 1;
        });

        foreach ($node['children'] as &$child) {
            if (($child['type'] ?? '') === 'folder') {
                $this->sortTree($child);
            }
        }
        unset($child);
    }

    private function sanitizeInnerPath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        if ($path === '' || str_contains($path, '..')) {
            return '';
        }

        return $path;
    }

    private function isPreviewable(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowed = [
            'sql', 'php', 'json', 'xml', 'txt', 'md', 'env', 'example',
            'js', 'css', 'html', 'blade', 'yml', 'yaml', 'ini', 'log',
        ];

        return in_array($ext, $allowed, true) || ! str_contains(basename($path), '.');
    }
}
