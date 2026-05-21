<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UserAvatarProcessor
{
    private const MAX_BYTES = 1_048_576;

    /**
     * บันทึกรูปเป็น JPEG ใต้ storage/app/public/user_avatars/{id}/avatar.jpg และบีบให้ไม่เกิน 1MB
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

        $im = @imagecreatefromstring($binary);
        if ($im === false) {
            throw new RuntimeException('ไฟล์รูปไม่รองรับหรือเสียหาย (ตรวจสอบว่า PHP GD รองรับรูปแบบนี้ เช่น JPEG/PNG/WebP)');
        }

        if (! imageistruecolor($im)) {
            $w = imagesx($im);
            $h = imagesy($im);
            $tc = imagecreatetruecolor($w, $h);
            $white = imagecolorallocate($tc, 255, 255, 255);
            imagefill($tc, 0, 0, $white);
            imagecopy($tc, $im, 0, 0, 0, 0, $w, $h);
            imagedestroy($im);
            $im = $tc;
        }

        $white = imagecolorallocate($im, 255, 255, 255);
        imagealphablending($im, true);
        $w0 = imagesx($im);
        $h0 = imagesy($im);
        $flat = imagecreatetruecolor($w0, $h0);
        imagefill($flat, 0, 0, $white);
        imagecopy($flat, $im, 0, 0, 0, 0, $w0, $h0);
        imagedestroy($im);
        $im = $flat;

        $relative = "user_avatars/{$userId}/avatar.jpg";
        $disk = Storage::disk('public');
        $this->ensurePublicDirectoryWritable("user_avatars/{$userId}");

        $maxSide = 2048;
        $quality = 90;
        $jpeg = null;

        for ($attempt = 0; $attempt < 48; $attempt++) {
            $work = $this->duplicateImage($im);
            $scaled = $this->scaleToMaxSide($work, $maxSide);
            ob_start();
            $jpegOk = @imagejpeg($scaled, null, $quality);
            $jpeg = ob_get_clean();
            imagedestroy($scaled);

            if ($jpegOk && $jpeg !== false && strlen($jpeg) <= self::MAX_BYTES) {
                break;
            }

            if ($quality > 55) {
                $quality -= 5;
            } elseif ($maxSide > 400) {
                $maxSide = (int) max(400, floor($maxSide * 0.82));
                $quality = 85;
            } else {
                $quality = max(40, $quality - 4);
            }
        }

        imagedestroy($im);

        if ($jpeg === false || strlen($jpeg) > self::MAX_BYTES) {
            throw new RuntimeException('ไม่สามารถบีบอัดรูปให้เล็กกว่า 1MB ได้ กรุณาใช้รูปที่มีความละเอียดต่ำกว่า');
        }

        $fullPath = $disk->path($relative);
        if (@file_put_contents($fullPath, $jpeg) === false) {
            throw new RuntimeException(
                'เขียนไฟล์รูปไม่สำเร็จ — ตรวจสอบสิทธิ์โฟลเดอร์ storage/app/public/user_avatars บนเซิร์ฟเวอร์'
            );
        }

        return $relative;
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
            $required = ['imagecreatefromstring', 'imagejpeg', 'imagecopyresampled'];
            foreach ($required as $fn) {
                if (! function_exists($fn)) {
                    $issues[] = "ฟังก์ชัน PHP {$fn} ไม่พร้อมใช้งาน";
                }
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
     * @param  \GdImage  $src
     * @return \GdImage
     */
    private function duplicateImage($src)
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        if ($dst === false) {
            throw new RuntimeException('ไม่สามารถสร้างภาพชั่วคราวได้ (หน่วยความจำเซิร์ฟเวอร์ไม่พอ?)');
        }
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);

        return $dst;
    }

    /**
     * @param  \GdImage  $src
     * @return \GdImage
     */
    private function scaleToMaxSide($src, int $maxSide)
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxSide && $h <= $maxSide) {
            return $src;
        }
        $r = min($maxSide / $w, $maxSide / $h);
        $nw = max(1, (int) round($w * $r));
        $nh = max(1, (int) round($h * $r));

        $out = @imagescale($src, $nw, $nh);
        if ($out !== false) {
            imagedestroy($src);

            return $out;
        }

        $out = imagecreatetruecolor($nw, $nh);
        if ($out === false) {
            imagedestroy($src);
            throw new RuntimeException('ไม่สามารถย่อขนาดรูปได้');
        }
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefill($out, 0, 0, $white);
        if (! @imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h)) {
            imagedestroy($out);
            imagedestroy($src);
            throw new RuntimeException('ไม่สามารถย่อขนาดรูปได้ (imagecopyresampled ล้มเหลว)');
        }
        imagedestroy($src);

        return $out;
    }
}
