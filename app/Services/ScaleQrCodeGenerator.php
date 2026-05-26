<?php

namespace App\Services;

use App\Models\Scale;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ScaleQrCodeGenerator
{
    /**
     * รูปแบบ SCA-YYMMDDXXXX (เช่น SCA-2605260001)
     */
    public function generateNext(?Carbon $date = null): string
    {
        $date = $date ?? now();
        $prefix = 'SCA-'.$date->format('ymd');
        $lockKey = 'scale-qr:'.$prefix;

        return Cache::lock($lockKey, 15)->block(10, function () use ($prefix, $date) {
            $last = Scale::query()
                ->where('qr_code', 'like', $prefix.'%')
                ->orderByDesc('qr_code')
                ->value('qr_code');

            $next = TankCodeGenerator::nextSequenceFromLast($last, $prefix);

            if ($next > 9999) {
                throw new \RuntimeException('รหัส QR เครื่องชั่งในวันนี้เต็มโควต้าแล้ว (สูงสุด 9999 ต่อวัน)');
            }

            return self::formatFromSequence($date, $next);
        });
    }

    public static function formatFromSequence(Carbon $date, int $sequence): string
    {
        return 'SCA-'.$date->format('ymd').str_pad((string) max(1, $sequence), 4, '0', STR_PAD_LEFT);
    }
}
