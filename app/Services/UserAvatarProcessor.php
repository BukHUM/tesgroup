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
        Storage::disk('public')->makeDirectory("user_avatars/{$userId}");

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

        Storage::disk('public')->put($relative, $jpeg, ['visibility' => 'public']);

        return $relative;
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
