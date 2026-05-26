<?php

namespace App\Services;

use App\Models\Inverter;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class InverterQrCodeGenerator
{
    /**
     * รูปแบบ INV-YYMMDDXXXX (เช่น INV-2605260001)
     */
    public function generateNext(?Carbon $date = null): string
    {
        $date = $date ?? now();
        $prefix = 'INV-'.$date->format('ymd');
        $lockKey = 'inverter-qr:'.$prefix;

        return Cache::lock($lockKey, 15)->block(10, function () use ($prefix, $date) {
            $last = Inverter::query()
                ->where('qr_code', 'like', $prefix.'%')
                ->orderByDesc('qr_code')
                ->value('qr_code');

            $next = TankCodeGenerator::nextSequenceFromLast($last, $prefix);

            if ($next > 9999) {
                throw new \RuntimeException('รหัส QR เครื่องแปลงไฟในวันนี้เต็มโควต้าแล้ว (สูงสุด 9999 ต่อวัน)');
            }

            return self::formatFromSequence($date, $next);
        });
    }

    public static function formatFromSequence(Carbon $date, int $sequence): string
    {
        return 'INV-'.$date->format('ymd').str_pad((string) max(1, $sequence), 4, '0', STR_PAD_LEFT);
    }
}
