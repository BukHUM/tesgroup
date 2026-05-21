<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UserAvatarProcessor
{
    /** ไฟล์ JPEG สุดท้ายไม่เกิน 1MB */
    private const MAX_BYTES = 1_048_576;

    /**
     * ย่อทันทีหลัง decode — กัน memory exhausted บน production (เช่น memory_limit 256M)
     * รูปจากกล้องมือถือมัก 3000–8000px ถ้าไม่ย่อก่อนจะใช้ RAM หลายร้อย MB
     */
    private const MAX_DECODE_SIDE = 1600;

    /** ด้านยาวสูงสุดของ avatar ที่บันทึก (แสดงบน UI ~128px) */
    private const MAX_OUTPUT_SIDE = 800;

    /** ปฏิเสธรูปที่ใหญ่ผิดปกติก่อน decode (ประมาณ 5000×5000) */
    private const MAX_INPUT_PIXELS = 25_000_000;

    /**
     * บันทึกรูปเป็น JPEG ใต้ storage/app/public/user_avatars/{id}/avatar.jpg
     *
     * @throws RuntimeException
     */
    public function storeAndOptimize(UploadedFile $file, int $userId): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('เซิร์ฟเวอร์ต้องเปิดใช้ PHP extension GD เพื่ออัปโหลดรูปพนักงาน');
        }

        try {
            $binary = $file->get();
        } catch (Throwable $e) {
            throw new RuntimeException('อ่านไฟล์รูปไม่สำเร็จ: '.$e->getMessage(), 0, $e);
        }
        if ($binary === '') {
            throw new RuntimeException('อ่านไฟล์รูปไม่สำเร็จ (ไฟล์ว่าง)');
        }

        $info = @getimagesizefromstring($binary);
        if ($info !== false) {
            $pixels = ($info[0] ?? 0) * ($info[1] ?? 0);
            if ($pixels > self::MAX_INPUT_PIXELS) {
                throw new RuntimeException(
                    'รูปมีความละเอียดสูงเกินไป ('.$info[0].'×'.$info[1].' px) — กรุณาใช้รูปที่เล็กลงหรือถ่ายใหม่'
                );
            }
        }

        $im = @imagecreatefromstring($binary);
        unset($binary);
        if ($im === false) {
            throw new RuntimeException('ไฟล์รูปไม่รองรับหรือเสียหาย (ตรวจสอบว่า PHP GD รองรับรูปแบบนี้ เช่น JPEG/PNG/WebP)');
        }

        try {
            $im = $this->normalizeForJpeg($im);
            $im = $this->downscaleInPlace($im, self::MAX_DECODE_SIDE);

            $relative = "user_avatars/{$userId}/avatar.jpg";
            $disk = Storage::disk('public');
            $this->ensurePublicDirectoryWritable("user_avatars/{$userId}");

            $maxSide = min(self::MAX_OUTPUT_SIDE, self::MAX_DECODE_SIDE);
            $quality = 88;
            $jpeg = null;

            for ($attempt = 0; $attempt < 32; $attempt++) {
                $im = $this->downscaleInPlace($im, $maxSide);

                ob_start();
                $jpegOk = @imagejpeg($im, null, $quality);
                $jpeg = ob_get_clean();

                if ($jpegOk && $jpeg !== false && strlen($jpeg) <= self::MAX_BYTES) {
                    break;
                }

                if ($quality > 58) {
                    $quality -= 6;
                } elseif ($maxSide > 320) {
                    $maxSide = (int) max(320, floor($maxSide * 0.82));
                    $quality = 82;
                } else {
                    $quality = max(42, $quality - 5);
                }
            }

            if ($jpeg === false || strlen($jpeg) > self::MAX_BYTES) {
                throw new RuntimeException(
                    'ไม่สามารถบีบอัดรูปให้เล็กกว่า 1MB ได้ — ระบบย่ออัตโนมัติแล้ว กรุณาลองรูปอื่น'
                );
            }

            $fullPath = $disk->path($relative);
            if (@file_put_contents($fullPath, $jpeg) === false) {
                throw new RuntimeException(
                    'เขียนไฟล์รูปไม่สำเร็จ — ตรวจสอบสิทธิ์โฟลเดอร์ storage/app/public/user_avatars บนเซิร์ฟเวอร์'
                );
            }

            return $relative;
        } finally {
            if (isset($im) && $im instanceof \GdImage) {
                imagedestroy($im);
            }
        }
    }

    /**
     * ตรวจสอบความพร้อมของเซิร์ฟเวอร์สำหรับอัปโหลดรูป (ใช้บน production/staging)
     *
     * @return list<string> รายการปัญหา (ว่าง = พร้อมใช้งาน)
     */
    public static function diagnoseEnvironment(): array
    {
        $issues = [];

        if (! extension_loaded('gd')) {
            $issues[] = 'PHP extension GD ยังไม่เปิด — เปิด extension=gd ใน php.ini';
        } else {
            $required = ['imagecreatefromstring', 'imagejpeg', 'imagecopyresampled', 'getimagesizefromstring'];
            foreach ($required as $fn) {
                if (! function_exists($fn)) {
                    $issues[] = "ฟังก์ชัน PHP {$fn} ไม่พร้อมใช้งาน";
                }
            }
        }

        $memoryLimit = ini_get('memory_limit');
        if (is_string($memoryLimit) && $memoryLimit !== '' && $memoryLimit !== '-1') {
            $bytes = self::parseIniBytes($memoryLimit);
            if ($bytes > 0 && $bytes < 192 * 1024 * 1024) {
                $issues[] = 'memory_limit ต่ำกว่า 192M ('.$memoryLimit.') — แนะนำ 256M ขึ้นไปสำหรับรูปจากกล้อง';
            }
        }

        $publicRoot = storage_path('app/public');
        if (! is_dir($publicRoot) && ! @mkdir($publicRoot, 0755, true) && ! is_dir($publicRoot)) {
            $issues[] = 'ไม่มีโฟลเดอร์ storage/app/public หรือสร้างไม่ได้';
        } elseif (! is_writable($publicRoot)) {
            $issues[] = 'storage/app/public เขียนไม่ได้ — chown/chmod ให้ user ของ web server (เช่น www-data)';
        }

        $testDir = $publicRoot.'/user_avatars/.write_test';
        if (! @mkdir($testDir, 0755, true) && ! is_dir($testDir)) {
            $issues[] = 'สร้างโฟลเดอร์ user_avatars ใต้ storage/app/public ไม่ได้';
        } else {
            $testFile = $testDir.'/probe.txt';
            if (@file_put_contents($testFile, 'ok') === false) {
                $issues[] = 'เขียนไฟล์ทดสอบใน user_avatars ไม่ได้';
            } else {
                @unlink($testFile);
            }
            @rmdir($testDir);
        }

        $link = public_path('storage');
        if (! is_link($link) && ! is_dir($link)) {
            $issues[] = 'ยังไม่มี public/storage — รัน php artisan storage:link (หรือใช้ route users.avatar.show แทน)';
        }

        return $issues;
    }

    protected static function parseIniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '-1') {
            return -1;
        }
        $unit = strtolower(substr($value, -1));
        $num = (int) $value;
        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => (int) $value,
        };
    }

    protected function ensurePublicDirectoryWritable(string $relativeDir): void
    {
        $disk = Storage::disk('public');
        $disk->makeDirectory($relativeDir);

        $dir = $disk->path($relativeDir);
        if (! is_dir($dir)) {
            throw new RuntimeException(
                'ไม่สามารถสร้างโฟลเดอร์เก็บรูปได้ ('.$relativeDir.') — ตรวจสอบสิทธิ์ storage/app/public'
            );
        }
        if (! is_writable($dir)) {
            throw new RuntimeException(
                'โฟลเดอร์เก็บรูปเขียนไม่ได้ ('.$relativeDir.') — ตั้งสิทธิ์ให้ web server บน production'
            );
        }
    }

    public function deleteStoredAvatar(User $user): void
    {
        $img = $user->user_img;
        if (is_string($img) && str_starts_with(trim($img), 'user_avatars/'.$user->id.'/')) {
            Storage::disk('public')->deleteDirectory('user_avatars/'.$user->id);
        }
    }

    public function deleteForUserId(int $userId): void
    {
        Storage::disk('public')->deleteDirectory('user_avatars/'.$userId);
    }

    /**
     * แปลงเป็น truecolor บนพื้นขาว (ครั้งเดียว ไม่สร้างสำเนาเต็มขนาดซ้ำ)
     *
     * @param  \GdImage  $im
     * @return \GdImage
     */
    private function normalizeForJpeg($im)
    {
        $w = imagesx($im);
        $h = imagesy($im);
        if ($w < 1 || $h < 1) {
            imagedestroy($im);
            throw new RuntimeException('รูปมีขนาดไม่ถูกต้อง');
        }

        if (imageistruecolor($im)) {
            return $im;
        }

        $tc = imagecreatetruecolor($w, $h);
        if ($tc === false) {
            imagedestroy($im);
            throw new RuntimeException('ไม่สามารถประมวลผลรูปได้ (หน่วยความจำไม่พอ)');
        }
        $white = imagecolorallocate($tc, 255, 255, 255);
        imagefill($tc, 0, 0, $white);
        imagecopy($tc, $im, 0, 0, 0, 0, $w, $h);
        imagedestroy($im);

        return $tc;
    }

    /**
     * ย่อด้านยาวให้ไม่เกิน $maxSide — คืน resource เดิมถ้าเล็กพอแล้ว
     *
     * @param  \GdImage  $src
     * @return \GdImage
     */
    private function downscaleInPlace($src, int $maxSide)
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxSide && $h <= $maxSide) {
            return $src;
        }

        $ratio = min($maxSide / $w, $maxSide / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $out = defined('IMG_BILINEAR_FIXED')
            ? @imagescale($src, $nw, $nh, IMG_BILINEAR_FIXED)
            : @imagescale($src, $nw, $nh);
        if ($out !== false) {
            imagedestroy($src);

            return $out;
        }

        $out = imagecreatetruecolor($nw, $nh);
        if ($out === false) {
            imagedestroy($src);
            throw new RuntimeException('ไม่สามารถย่อขนาดรูปได้ (หน่วยความจำไม่พอ)');
        }
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefill($out, 0, 0, $white);
        if (! @imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h)) {
            imagedestroy($out);
            imagedestroy($src);
            throw new RuntimeException('ไม่สามารถย่อขนาดรูปได้');
        }
        imagedestroy($src);

        return $out;
    }
}
