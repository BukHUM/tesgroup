<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\User;
use App\Services\LegacyUserAvatarImportService;
use App\Services\UserAvatarProcessor;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImportLegacyUserAvatarsCommand extends Command
{
    protected $signature = 'users:import-legacy-avatars
                            {--execute : บันทึกรูปและอัปเดต DB จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--csv= : path CSV tb_user (default: data-log/tb_user_*.csv ล่าสุด)}
                            {--source= : โฟลเดอร์รูปต้นทาง (default: data-log/users)}
                            {--zip= : ไฟล์ zip รูป (default: data-log/users.zip — แตกอัตโนมัติถ้าโฟลเดอร์ยังไม่มีรูป)}
                            {--mode=optimize : optimize=แปลงเป็น user_avatars/.../avatar.jpg · copy=คงไฟล์เดิมใต้ img.../}
                            {--user-id= : จำกัด user id เดียว}
                            {--only-missing : ข้ามผู้ใช้ที่แสดงรูปได้แล้ว}
                            {--force : แทนที่รูปที่มีอยู่}
                            {--clear-icons : ตั้ง user_img=null สำหรับ icon_user_page.png}
                            {--from-db : ใช้ user_img จาก DB แทน CSV}';

    protected $description = 'นำรูปพนักงานจาก data-log/users (หรือ users.zip) เข้า storage — รัน dry-run ก่อน แล้วใส่ --execute';

    public function handle(
        LegacyUserAvatarImportService $importService,
        UserAvatarProcessor $avatarProcessor
    ): int {
        if (! SchemaCache::hasTable('tb_user') || ! SchemaCache::hasColumn('tb_user', 'user_img')) {
            $this->error('ไม่พบคอลัมน์ tb_user.user_img');

            return self::FAILURE;
        }

        $execute = (bool) $this->option('execute');
        $mode = strtolower((string) $this->option('mode'));
        if (! in_array($mode, ['optimize', 'copy'], true)) {
            $this->error('--mode ต้องเป็น optimize หรือ copy');

            return self::FAILURE;
        }

        $dataLogDir = base_path('data-log');
        $sourceDir = $this->resolvePath((string) $this->option('source'), $dataLogDir.'/users');
        $zipPath = $this->resolvePath((string) $this->option('zip'), $dataLogDir.'/users.zip');

        try {
            $sourceDir = $this->prepareSourceDirectory($importService, $sourceDir, $zipPath);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $csvPath = $this->resolveCsvPath($importService, $dataLogDir);
        $fromDb = (bool) $this->option('from-db');
        $userImgMap = [];

        if (! $fromDb) {
            if ($csvPath === null) {
                $this->warn('ไม่พบ CSV tb_user_*.csv — ใช้ --from-db หรือระบุ --csv=');
                $fromDb = true;
            } else {
                try {
                    $userImgMap = $importService->readUserImgMapFromCsv($csvPath);
                    $this->line("CSV: {$csvPath} (".count($userImgMap).' แถว)');
                } catch (\Throwable $e) {
                    $this->error($e->getMessage());

                    return self::FAILURE;
                }
            }
        }

        if ($fromDb) {
            $this->line('แหล่ง user_img: คอลัมน์ใน DB');
        }

        $this->line("โฟลเดอร์รูป: {$sourceDir}");
        $this->line('โหมด: '.$mode);
        $this->info($execute ? '[EXECUTE]' : '[DRY-RUN]');

        $query = User::query()->orderBy('id');
        $userId = $this->option('user-id');
        if ($userId !== null && $userId !== '') {
            $query->where('id', (int) $userId);
        }

        $users = $query->get();
        if ($users->isEmpty()) {
            $this->warn('ไม่พบผู้ใช้ตามเงื่อนไข');

            return self::SUCCESS;
        }

        $stats = [
            'import' => 0,
            'skip_ok' => 0,
            'skip_no_img' => 0,
            'skip_icon' => 0,
            'skip_not_in_csv' => 0,
            'skip_no_file' => 0,
            'clear_icon' => 0,
            'fail' => 0,
        ];

        $rows = [];

        foreach ($users as $user) {
            $userImg = $fromDb
                ? trim((string) $user->user_img)
                : ($userImgMap[$user->id] ?? null);

            if ($userImg === null && ! $fromDb) {
                $stats['skip_not_in_csv']++;
                $rows[] = [$user->id, $user->uname, '—', 'ข้าม', 'ไม่มีใน CSV'];

                continue;
            }

            $userImg = (string) $userImg;

            if ($importService->isPlaceholder($userImg)) {
                if ($this->option('clear-icons') && $execute && $userImg === LegacyUserAvatarImportService::ICON_PLACEHOLDER) {
                    $user->forceFill(['user_img' => null])->save();
                    $stats['clear_icon']++;
                    $rows[] = [$user->id, $user->uname, $userImg, 'ล้าง icon', 'user_img=null'];
                } else {
                    $stats['skip_icon']++;
                    $rows[] = [$user->id, $user->uname, $userImg ?: '—', 'ข้าม', 'placeholder/ว่าง'];
                }

                continue;
            }

            if ($this->option('only-missing') && $user->avatarStorageMeta() !== null) {
                $stats['skip_ok']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'ข้าม', 'มีรูปแล้ว'];

                continue;
            }

            if (
                ! $this->option('force')
                && $importService->isNewFormatPath($userImg)
                && Storage::disk('public')->exists(trim($userImg))
            ) {
                $stats['skip_ok']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'ข้าม', 'รูปแบบใหม่มีแล้ว'];

                continue;
            }

            $sourcePath = $importService->resolveImagePath($sourceDir, (int) $user->id, $userImg);
            if ($sourcePath === null) {
                $stats['skip_no_file']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'ข้าม', 'ไม่พบไฟล์ต้นทาง'];

                continue;
            }

            if (! $importService->isSupportedImageFile($sourcePath)) {
                $stats['skip_no_file']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'ข้าม', 'ไม่ใช่ไฟล์รูป ('.pathinfo($sourcePath, PATHINFO_EXTENSION).')'];

                continue;
            }

            if (! $execute) {
                $stats['import']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'จะ import', basename($sourcePath)];

                continue;
            }

            try {
                if ($mode === 'optimize') {
                    $this->importOptimized($avatarProcessor, $user, $sourcePath);
                } else {
                    $this->importCopy($user, $userImg, $sourcePath);
                }
                $stats['import']++;
                $rows[] = [$user->id, $user->uname, $user->user_img, 'สำเร็จ', basename($sourcePath)];
            } catch (\Throwable $e) {
                $stats['fail']++;
                $rows[] = [$user->id, $user->uname, $userImg, 'ล้มเหลว', $e->getMessage()];
                report($e);
            }
        }

        if ($rows !== []) {
            $this->table(['ID', 'uname', 'user_img', 'ผล', 'รายละเอียด'], $rows);
        }

        $this->newLine();
        $this->line('สรุป: import='.$stats['import']
            .' · ข้ามมีรูปแล้ว='.$stats['skip_ok']
            .' · ข้ามไม่มีไฟล์='.$stats['skip_no_file']
            .' · ข้าม placeholder='.$stats['skip_icon']
            .' · ไม่มีใน CSV='.$stats['skip_not_in_csv']
            .' · ล้าง icon='.$stats['clear_icon']
            .' · ล้มเหลว='.$stats['fail']);

        if (! $execute) {
            $this->newLine();
            $this->comment('รันอีกครั้งพร้อม --execute เพื่อ import จริง');
            $this->comment('ตัวอย่าง: php artisan users:import-legacy-avatars --execute --only-missing');
        }

        return $stats['fail'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function prepareSourceDirectory(
        LegacyUserAvatarImportService $importService,
        string $sourceDir,
        string $zipPath
    ): string {
        if ($importService->directoryHasImageFiles($sourceDir)) {
            return $sourceDir;
        }

        if (! is_file($zipPath)) {
            if (! is_dir($sourceDir)) {
                throw new \RuntimeException(
                    "ไม่พบโฟลเดอร์รูป ({$sourceDir}) และไม่พบ zip ({$zipPath}) — วาง users.zip ที่ data-log/users.zip"
                );
            }

            throw new \RuntimeException(
                "โฟลเดอร์ {$sourceDir} ไม่มีไฟล์รูป — วาง users.zip ที่ data-log/users.zip แล้วรันใหม่"
            );
        }

        $this->warn("แตก zip: {$zipPath} → ".dirname($sourceDir));
        $importService->extractZip($zipPath, $sourceDir);

        if (! $importService->directoryHasImageFiles($sourceDir)) {
            throw new \RuntimeException('แตก zip แล้วแต่ไม่พบไฟล์รูปใน '.$sourceDir);
        }

        return $sourceDir;
    }

    private function resolveCsvPath(LegacyUserAvatarImportService $importService, string $dataLogDir): ?string
    {
        $csvOption = $this->option('csv');
        if ($csvOption !== null && $csvOption !== '') {
            $path = $this->resolvePath((string) $csvOption, (string) $csvOption);

            return is_file($path) ? $path : null;
        }

        return $importService->findLatestUserCsv($dataLogDir);
    }

    private function resolvePath(string $option, string $default): string
    {
        if ($option === '') {
            return $default;
        }

        if (str_starts_with($option, DIRECTORY_SEPARATOR) || preg_match('/^[A-Za-z]:[\\\\\/]/', $option)) {
            return $option;
        }

        return base_path($option);
    }

    private function importOptimized(UserAvatarProcessor $processor, User $user, string $sourcePath): void
    {
        $mime = mime_content_type($sourcePath) ?: 'image/jpeg';
        $uploaded = new UploadedFile(
            $sourcePath,
            basename($sourcePath),
            $mime,
            null,
            true
        );

        $processor->deleteStoredAvatar($user);
        $path = $processor->storeAndOptimize($uploaded, (int) $user->id);
        $user->forceFill(['user_img' => $path])->save();
    }

    private function importCopy(User $user, string $userImg, string $sourcePath): void
    {
        $filename = basename($userImg);
        if ($filename === '' || str_contains($filename, '/')) {
            $filename = basename($sourcePath);
        }

        $relative = 'img'.$user->id.'/'.$filename;
        $disk = Storage::disk('public');
        $disk->put($relative, file_get_contents($sourcePath));

        if (trim((string) $user->user_img) !== $filename) {
            $user->forceFill(['user_img' => $filename])->save();
        }
    }
}
