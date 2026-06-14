<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class LegacyUserAvatarImportService
{
    public const ICON_PLACEHOLDER = 'icon_user_page.png';

    /**
     * หาไฟล์รูปต้นทางจากโฟลเดอร์ legacy (data-log/users)
     */
    public function resolveImagePath(string $sourceDir, int $userId, string $userImg): ?string
    {
        $userImg = trim($userImg);
        if ($userImg === '' || $this->isPlaceholder($userImg)) {
            return null;
        }

        if ($this->isNewFormatPath($userImg)) {
            return null;
        }

        $candidates = [];
        if (preg_match('/^img\d+_/', $userImg)) {
            $candidates[] = $this->joinPath($sourceDir, 'img'.$userId, $userImg);
        }
        $candidates[] = $this->joinPath($sourceDir, $userImg);
        $candidates[] = $this->joinPath($sourceDir, 'img'.$userId, $userImg);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    public function isPlaceholder(string $userImg): bool
    {
        $userImg = trim($userImg);

        return $userImg === '' || $userImg === self::ICON_PLACEHOLDER;
    }

    public function isNewFormatPath(string $userImg): bool
    {
        return str_starts_with(trim($userImg), 'user_avatars/');
    }

    /**
     * แตก zip ไปยัง data-log/users (รองรับ zip ที่มี prefix users/ หรือไฟล์ flat ที่ root)
     */
    public function extractZip(string $zipPath, string $targetUsersDir): void
    {
        if (! is_file($zipPath)) {
            throw new RuntimeException("ไม่พบไฟล์ zip: {$zipPath}");
        }

        $zip = new ZipArchive();
        $opened = $zip->open($zipPath);
        if ($opened !== true) {
            throw new RuntimeException("เปิด zip ไม่ได้: {$zipPath} (code {$opened})");
        }

        $hasUsersPrefix = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name !== false && str_starts_with(str_replace('\\', '/', $name), 'users/')) {
                $hasUsersPrefix = true;
                break;
            }
        }

        $extractTo = $hasUsersPrefix ? dirname($targetUsersDir) : $targetUsersDir;
        if (! is_dir($extractTo) && ! mkdir($extractTo, 0755, true) && ! is_dir($extractTo)) {
            $zip->close();
            throw new RuntimeException("สร้างโฟลเดอร์ไม่ได้: {$extractTo}");
        }

        if (! $zip->extractTo($extractTo)) {
            $zip->close();
            throw new RuntimeException("แตก zip ไม่สำเร็จ: {$zipPath}");
        }

        $zip->close();
    }

    public function directoryHasImageFiles(string $dir): bool
    {
        if (! is_dir($dir)) {
            return false;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $this->isImageExtension($file->getFilename())) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string> id => user_img
     */
    public function readUserImgMapFromCsv(string $csvPath): array
    {
        if (! is_file($csvPath)) {
            throw new RuntimeException("ไม่พบ CSV: {$csvPath}");
        }

        $map = [];
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            throw new RuntimeException("เปิด CSV ไม่ได้: {$csvPath}");
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            throw new RuntimeException("CSV ว่าง: {$csvPath}");
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }
            $data = array_combine($header, $row);
            if (! isset($data['id'])) {
                continue;
            }
            $id = (int) $data['id'];
            $map[$id] = trim((string) ($data['user_img'] ?? ''));
        }

        fclose($handle);

        return $map;
    }

    public function findLatestUserCsv(string $dataLogDir): ?string
    {
        $pattern = rtrim($dataLogDir, '/\\').DIRECTORY_SEPARATOR.'tb_user_*.csv';
        $files = glob($pattern);
        if ($files === false || $files === []) {
            return null;
        }

        usort($files, fn (string $a, string $b) => strcmp($b, $a));

        return $files[0];
    }

    public function isSupportedImageFile(string $path): bool
    {
        return $this->isImageExtension(basename($path));
    }

    private function isImageExtension(string $filename): bool
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }

    private function joinPath(string ...$parts): string
    {
        return implode(DIRECTORY_SEPARATOR, $parts);
    }
}
