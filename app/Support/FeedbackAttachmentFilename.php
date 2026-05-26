<?php

namespace App\Support;

use Carbon\Carbon;

class FeedbackAttachmentFilename
{
    /**
     * ชื่อไฟล์มาตรฐาน: FB-{ticketId}-{seq}-{YYYYMMDD}-{HHmmss}.{ext}
     */
    public static function make(int $ticketId, int $sequence, string $extension, ?Carbon $uploadedAt = null): string
    {
        $uploadedAt ??= Carbon::now();
        $ext = strtolower(ltrim($extension, '.'));

        return sprintf(
            'FB-%d-%02d-%s.%s',
            $ticketId,
            max(1, $sequence),
            $uploadedAt->format('Ymd-His'),
            $ext !== '' ? $ext : 'bin'
        );
    }
}
