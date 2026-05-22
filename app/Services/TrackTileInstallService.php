<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TrackTileInstallService
{
    /**
     * @return array{min_lng: float, min_lat: float, max_lng: float, max_lat: float}
     */
    public function parseBbox(?string $bbox): array
    {
        $raw = $bbox ?? (string) config('line.track.tiles_bbox', '100.3,13.5,101.0,14.2');
        $parts = array_map('trim', explode(',', $raw));

        if (count($parts) !== 4) {
            throw new \InvalidArgumentException('TRACK_TILES_BBOX ต้องเป็น minLng,minLat,maxLng,maxLat (4 ค่า)');
        }

        return [
            'min_lng' => (float) $parts[0],
            'min_lat' => (float) $parts[1],
            'max_lng' => (float) $parts[2],
            'max_lat' => (float) $parts[3],
        ];
    }

    public function tilesRoot(): string
    {
        return public_path('tiles');
    }

    public function cacheRoot(): string
    {
        return storage_path('tiles-cache');
    }

    /** วาง zip/โฟลเดอร์ export จาก MobAC ไว้ที่นี่ แล้วรัน track:install-tiles */
    public function importInboxPath(): string
    {
        return storage_path('tiles-import');
    }

    public function ensureBlankTile(): void
    {
        $path = $this->tilesRoot().'/_missing.png';
        if (File::isFile($path)) {
            return;
        }

        File::ensureDirectoryExists($this->tilesRoot());

        if (! extension_loaded('gd')) {
            File::put($path, base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==',
                true
            ));

            return;
        }

        $img = imagecreatetruecolor(256, 256);
        $bg = imagecolorallocate($img, 229, 231, 235);
        $line = imagecolorallocate($img, 209, 213, 219);
        imagefill($img, 0, 0, $bg);
        for ($i = 0; $i < 256; $i += 32) {
            imageline($img, $i, 0, $i, 255, $line);
            imageline($img, 0, $i, 255, $i, $line);
        }
        imagepng($img, $path);
        imagedestroy($img);
    }

    /**
     * @return array{created: int, skipped: int, total: int}
     */
    public function generateDemoTiles(?string $bbox = null): array
    {
        $this->ensureBlankTile();
        $box = $this->parseBbox($bbox);
        $zMin = (int) config('line.track.tiles_zoom_min', 10);
        $zMax = (int) config('line.track.tiles_zoom_max', 14);

        $created = 0;
        $skipped = 0;
        $total = 0;

        for ($z = $zMin; $z <= $zMax; $z++) {
            $xMin = $this->lonToTileX($box['min_lng'], $z);
            $xMax = $this->lonToTileX($box['max_lng'], $z);
            $yMin = $this->latToTileY($box['max_lat'], $z);
            $yMax = $this->latToTileY($box['min_lat'], $z);

            for ($x = $xMin; $x <= $xMax; $x++) {
                for ($y = $yMin; $y <= $yMax; $y++) {
                    $total++;
                    $path = $this->tilesRoot()."/{$z}/{$x}/{$y}.png";
                    if (File::isFile($path)) {
                        $skipped++;

                        continue;
                    }

                    File::ensureDirectoryExists(dirname($path));
                    $this->writeDemoTilePng($path, $z, $x, $y);
                    $created++;
                }
            }
        }

        return compact('created', 'skipped', 'total');
    }

    /**
     * @return array{ok: bool, message: string, output: string}
     */
    public function runDockerPipeline(?string $bbox = null, bool $force = false): array
    {
        if (! $this->dockerAvailable()) {
            return [
                'ok' => false,
                'message' => 'ไม่พบ Docker — ติดตั้ง Docker Desktop หรือใช้ php artisan track:generate-tiles --demo',
                'output' => '',
            ];
        }

        $script = base_path('scripts/generate-local-tiles.ps1');
        if (! File::isFile($script)) {
            return ['ok' => false, 'message' => 'ไม่พบ scripts/generate-local-tiles.ps1', 'output' => ''];
        }

        $box = $this->parseBbox($bbox);
        $bboxArg = implode(',', [$box['min_lng'], $box['min_lat'], $box['max_lng'], $box['max_lat']]);

        $cmd = 'powershell -NoProfile -ExecutionPolicy Bypass -File '
            .escapeshellarg($script)
            .' -Bbox '.escapeshellarg($bboxArg)
            .' -ProjectRoot '.escapeshellarg(base_path());

        if ($force) {
            $cmd .= ' -Force';
        }

        $output = [];
        $code = 0;
        exec($cmd.' 2>&1', $output, $code);

        $text = implode("\n", $output);

        return [
            'ok' => $code === 0,
            'message' => $code === 0 ? 'สร้าง tile จาก OSM (Docker) สำเร็จ' : 'สร้าง tile ไม่สำเร็จ (exit '.$code.')',
            'output' => $text,
        ];
    }

    public function dockerAvailable(): bool
    {
        $output = [];
        exec('docker version 2>&1', $output, $code);

        return $code === 0;
    }

    /**
     * ติดตั้งชุด tile สำเร็จรูป (export จาก MobAC / เครื่องอื่น) — ไม่ใช้ Docker
     *
     * @return array{copied: int, skipped: int}
     */
    public function installFromArchiveOrDirectory(string $source, bool $force = false): array
    {
        $workDir = null;
        $fromDir = $source;

        if (is_file($source) && Str::endsWith(strtolower($source), '.zip')) {
            if (! class_exists(\ZipArchive::class)) {
                throw new \RuntimeException('PHP ต้องเปิด extension zip');
            }
            $workDir = $this->cacheRoot().'/zip-'.uniqid('', true);
            File::ensureDirectoryExists($workDir);
            $zip = new \ZipArchive;
            if ($zip->open($source) !== true) {
                throw new \RuntimeException('เปิดไฟล์ zip ไม่ได้');
            }
            $zip->extractTo($workDir);
            $zip->close();
            $fromDir = $this->findTilesRootInDirectory($workDir) ?? $workDir;
        } elseif (is_dir($source)) {
            $fromDir = $this->findTilesRootInDirectory($source) ?? $source;
        } else {
            throw new \InvalidArgumentException('source ต้องเป็นโฟลเดอร์หรือไฟล์ .zip');
        }

        $copied = 0;
        $skipped = 0;

        $fromDir = rtrim(str_replace('\\', '/', $fromDir), '/');

        foreach (File::allFiles($fromDir) as $filePath) {
            $filePath = str_replace('\\', '/', (string) $filePath);
            if (! Str::endsWith(strtolower($filePath), '.png')) {
                continue;
            }

            $relative = Str::after($filePath, $fromDir.'/');
            if (! preg_match('#^\d+/\d+/\d+\.png$#', $relative)) {
                continue;
            }

            $dest = $this->tilesRoot().'/'.$relative;
            if (File::isFile($dest) && ! $force) {
                $skipped++;

                continue;
            }

            File::ensureDirectoryExists(dirname($dest));
            File::copy($filePath, $dest);
            $copied++;
        }

        if ($workDir !== null && File::isDirectory($workDir)) {
            File::deleteDirectory($workDir);
        }

        if ($copied === 0 && $skipped === 0) {
            throw new \RuntimeException(
                'ไม่พบไฟล์รูปแบบ {z}/{x}/{y}.png ในแหล่งที่เลือก — export จาก MobAC เป็น Folder แล้วชี้ path โฟลเดอร์นั้น'
            );
        }

        return compact('copied', 'skipped');
    }

    private function findTilesRootInDirectory(string $dir): ?string
    {
        if ($this->directoryHasTileStructure($dir)) {
            return $dir;
        }

        foreach (File::directories($dir) as $sub) {
            $found = $this->findTilesRootInDirectory($sub);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }

    private function directoryHasTileStructure(string $dir): bool
    {
        foreach (File::directories($dir) as $zoomDir) {
            if (! ctype_digit(basename($zoomDir))) {
                continue;
            }
            foreach (File::directories($zoomDir) as $xDir) {
                if (File::files($xDir) !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{png_count: int, zoom_levels: list<int>, ready: bool, mode: ?string}
     */
    public function status(): array
    {
        $root = $this->tilesRoot();
        if (! File::isDirectory($root)) {
            return ['png_count' => 0, 'zoom_levels' => [], 'ready' => false, 'mode' => null];
        }

        $pngCount = 0;
        $zooms = [];
        $mode = null;

        if (File::exists($root.'/.demo')) {
            $mode = 'demo';
        }

        foreach (File::directories($root) as $dir) {
            $name = basename($dir);
            if (! ctype_digit($name)) {
                continue;
            }

            $zooms[] = (int) $name;
            foreach (File::allFiles($dir) as $file) {
                if (Str::endsWith($file->getFilename(), '.png')) {
                    $pngCount++;
                }
            }
        }

        sort($zooms);

        if ($mode === null && File::exists($root.'/.osm-tiles')) {
            $mode = 'osm';
        }

        $minExpected = (int) config('line.track.tiles_min_png_count', 20);

        return [
            'png_count' => $pngCount,
            'zoom_levels' => $zooms,
            'ready' => $pngCount >= $minExpected,
            'mode' => $mode ?? ($pngCount > 0 ? 'unknown' : null),
        ];
    }

    private function writeDemoTilePng(string $path, int $z, int $x, int $y): void
    {
        if (! extension_loaded('gd')) {
            File::copy($this->tilesRoot().'/_missing.png', $path);

            return;
        }

        $img = imagecreatetruecolor(256, 256);
        $bg = imagecolorallocate($img, 243, 244, 246);
        $accent = imagecolorallocate($img, 191, 219, 254);
        $textColor = imagecolorallocate($img, 107, 114, 128);
        imagefill($img, 0, 0, $bg);
        imagefilledrectangle($img, 8, 8, 248, 248, $accent);
        imagestring($img, 2, 12, 118, "DEMO z{$z}", $textColor);
        imagestring($img, 1, 12, 134, "{$x}/{$y}", $textColor);
        imagepng($img, $path);
        imagedestroy($img);
    }

    private function lonToTileX(float $lon, int $z): int
    {
        return (int) floor(($lon + 180.0) / 360.0 * (2 ** $z));
    }

    private function latToTileY(float $lat, int $z): int
    {
        $latRad = deg2rad($lat);

        return (int) floor((1.0 - log(tan($latRad) + 1.0 / cos($latRad)) / M_PI) / 2.0 * (2 ** $z));
    }
}
