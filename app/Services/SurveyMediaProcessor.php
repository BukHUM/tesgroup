<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class SurveyMediaProcessor
{
    private const IMAGE_MIMES = [
        'image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp',
    ];

    private const VIDEO_MIMES = [
        'video/mp4', 'video/quicktime', 'video/webm', 'video/3gpp', 'video/x-m4v',
    ];

    public function isAllowedMime(string $mime): bool
    {
        $mime = strtolower($mime);

        return in_array($mime, self::IMAGE_MIMES, true)
            || in_array($mime, self::VIDEO_MIMES, true);
    }

    public function mediaTypeForMime(string $mime): string
    {
        return in_array(strtolower($mime), self::IMAGE_MIMES, true) ? 'image' : 'video';
    }

    /**
     * @return array{contents: string, mime_type: string, extension: string, original_name: string, media_type: string}
     */
    public function process(UploadedFile $file): array
    {
        $mime = strtolower($file->getMimeType() ?: 'application/octet-stream');
        if (! $this->isAllowedMime($mime)) {
            throw new RuntimeException('รองรับเฉพาะรูปภาพ (JPG/PNG) หรือวิดีโอ (MP4/MOV/WebM)');
        }

        $originalName = Str::limit(basename($file->getClientOriginalName()), 200, '');

        if ($this->mediaTypeForMime($mime) === 'image') {
            $processed = $this->processImage($file, $originalName, $mime);

            return array_merge($processed, ['media_type' => 'image']);
        }

        return array_merge($this->processVideo($file, $originalName, $mime), ['media_type' => 'video']);
    }

    /**
     * @return array{contents: string, mime_type: string, extension: string, original_name: string}
     */
    protected function processImage(UploadedFile $file, string $originalName, string $mime): array
    {
        $targetMax = (int) config('survey.media.max_image_bytes', 1024 * 1024);

        if (! extension_loaded('gd')) {
            $contents = $file->get();
            if (strlen($contents) > $targetMax) {
                throw new RuntimeException('รูปภาพต้องไม่เกิน 1 MB — ระบบไม่สามารถบีบอัดได้');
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

        $maxSide = (int) config('survey.media.image_max_side', 1600);
        $quality = (int) config('survey.media.image_jpeg_quality', 82);
        $jpeg = null;

        for ($attempt = 0; $attempt < 40; $attempt++) {
            $scaled = $this->scaleToMaxSide($im, $maxSide);
            ob_start();
            $ok = @imagejpeg($scaled, null, $quality);
            $jpeg = ob_get_clean();
            imagedestroy($scaled);
            if ($ok && $jpeg !== false && strlen($jpeg) <= $targetMax) {
                break;
            }
            if ($quality > 45) {
                $quality -= 5;
            } else {
                $maxSide = (int) max(640, floor($maxSide * 0.85));
                $quality = 78;
            }
        }

        imagedestroy($im);

        if ($jpeg === false || strlen($jpeg) > $targetMax) {
            throw new RuntimeException('ไม่สามารถบีบอัดรูปให้ไม่เกิน 1 MB ได้ กรุณาใช้รูปที่เล็กลง');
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
     * @return array{contents: string, mime_type: string, extension: string, original_name: string}
     */
    protected function processVideo(UploadedFile $file, string $originalName, string $mime): array
    {
        $max = (int) config('survey.media.max_video_bytes', 12 * 1024 * 1024);
        $contents = $file->get();
        $size = strlen($contents);

        if ($size > $max) {
            throw new RuntimeException('วิดีโอต้องไม่เกิน '.round($max / 1024 / 1024).' MB — กรุณาอัดคลิปสั้นลงหรือลดความละเอียด');
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        if ($ext === '') {
            $ext = match ($mime) {
                'video/quicktime' => 'mov',
                'video/webm' => 'webm',
                'video/3gpp' => '3gp',
                default => 'mp4',
            };
        }

        return [
            'contents' => $contents,
            'mime_type' => $mime,
            'extension' => $ext,
            'original_name' => $originalName,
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
