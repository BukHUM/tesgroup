<?php

namespace App\Services;

use App\Models\Printer;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class PrinterQrCodeGenerator
{
    /**
     * รูปแบบ PRT-YYMMDDXXXX (เช่น PRT-2605260001)
     */
    public function generateNext(?Carbon $date = null): string
    {
        $date = $date ?? now();
        $prefix = 'PRT-'.$date->format('ymd');
        $lockKey = 'printer-qr:'.$prefix;

        return Cache::lock($lockKey, 15)->block(10, function () use ($prefix, $date) {
            $last = Printer::query()
                ->where('qr_code', 'like', $prefix.'%')
                ->orderByDesc('qr_code')
                ->value('qr_code');

            $next = TankCodeGenerator::nextSequenceFromLast($last, $prefix);

            if ($next > 9999) {
                throw new \RuntimeException('รหัส QR ปริ๊นเตอร์ในวันนี้เต็มโควต้าแล้ว (สูงสุด 9999 ต่อวัน)');
            }

            return self::formatFromSequence($date, $next);
        });
    }

    public static function formatFromSequence(Carbon $date, int $sequence): string
    {
        return 'PRT-'.$date->format('ymd').str_pad((string) max(1, $sequence), 4, '0', STR_PAD_LEFT);
    }
}
