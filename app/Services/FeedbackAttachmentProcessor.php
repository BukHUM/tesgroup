<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class FeedbackAttachmentProcessor
{
    private const IMAGE_MIMES = [
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
    ];

    /**
     * @return array{contents: string, mime_type: string, extension: string, original_name: string}
     */
    public function process(UploadedFile $file): array
    {
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $originalName = Str::limit(basename($file->getClientOriginalName()), 200, '');

        if ($this->isImage($mime)) {
            return $this->processImage($file, $originalName, $mime);
        }

        $contents = $file->get();
        $maxDoc = (int) config('feedback.attachments.max_document_bytes', 15 * 1024 * 1024);
        if (strlen($contents) > $maxDoc) {
            throw new RuntimeException('ไฟล์เอกสารต้องไม่เกิน '.round($maxDoc / 1024 / 1024).' MB');
        }

        return [
            'contents' => $contents,
            'mime_type' => $mime,
            'extension' => $file->getClientOriginalExtension() ?: 'bin',
            'original_name' => $originalName,
        ];
    }

    protected function isImage(string $mime): bool
    {
        return in_array(strtolower($mime), self::IMAGE_MIMES, true);
    }

    /**
     * @return array{contents: string, mime_type: string, extension: string, original_name: string}
     */
    protected function processImage(UploadedFile $file, string $originalName, string $mime): array
    {
        if (! extension_loaded('gd')) {
            $contents = $file->get();
            $max = (int) config('feedback.attachments.max_image_bytes', 5 * 1024 * 1024);
            if (strlen($contents) > $max) {
                throw new RuntimeException('รูปภาพต้องไม่เกิน '.round($max / 1024 / 1024).' MB');
            }

            return [
                'contents' => $contents,
                'mime_type' => $mime,
                'extension' => $file->getClientOriginalExtension() ?: 'jpg',
                'original_name' => $originalName,
            ];
        }

        $binary = $file->get();
        if ($binary === '') {
            throw new RuntimeException('ไฟล์รูปว่างเปล่า');
        }

        $im = @imagecreatefromstring($binary);
        if ($im === false) {
            throw new RuntimeException('ไฟล์รูปไม่รองรับหรือเสียหาย');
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

        $maxSide = (int) config('feedback.attachments.image_max_side', 1920);
        $targetMax = (int) config('feedback.attachments.image_target_max_bytes', 2 * 1024 * 1024);
        $quality = (int) config('feedback.attachments.image_jpeg_quality', 85);

        $work = $im;
        $jpeg = null;

        for ($attempt = 0; $attempt < 36; $attempt++) {
            $scaled = $this->scaleToMaxSide($work, $maxSide);
            ob_start();
            $ok = @imagejpeg($scaled, null, $quality);
            $jpeg = ob_get_clean();
            imagedestroy($scaled);
            if ($ok && $jpeg !== false && strlen($jpeg) <= $targetMax) {
                break;
            }
            if ($quality > 50) {
                $quality -= 5;
            } else {
                $maxSide = (int) max(800, floor($maxSide * 0.85));
                $quality = 82;
            }
        }

        imagedestroy($im);

        if ($jpeg === false || strlen($jpeg) > $targetMax) {
            throw new RuntimeException('ไม่สามารถบีบอัดรูปให้เหมาะสมได้ กรุณาใช้รูปที่เล็กลง');
        }

        $base = pathinfo($originalName, PATHINFO_FILENAME);

        return [
            'contents' => $jpeg,
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'original_name' => $base.'.jpg',
        ];
    }

    /**
     * @param  \GdImage  $src
     * @return \GdImage
     */
    protected function scaleToMaxSide($src, int $maxSide)
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= $maxSide && $h <= $maxSide) {
            $dup = imagecreatetruecolor($w, $h);
            imagecopy($dup, $src, 0, 0, 0, 0, $w, $h);

            return $dup;
        }
        $r = min($maxSide / $w, $maxSide / $h);
        $nw = max(1, (int) round($w * $r));
        $nh = max(1, (int) round($h * $r));
        $out = @imagescale($src, $nw, $nh);
        if ($out !== false) {
            return $out;
        }
        $out = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($out, 255, 255, 255);
        imagefill($out, 0, 0, $white);
        imagecopyresampled($out, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $out;
    }
}
