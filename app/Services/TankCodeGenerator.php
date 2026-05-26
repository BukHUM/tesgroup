<?php

namespace App\Services;

use App\Models\TankQrcode;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class TankCodeGenerator
{
    /**
     * รูปแบบ BIN-YYMMDDXXXX (เช่น BIN-2605260001)
     */
    public function generateNext(?Carbon $date = null): string
    {
        $date = $date ?? now();
        $prefix = 'BIN-'.$date->format('ymd');
        $lockKey = 'tank-code:'.$prefix;

        return Cache::lock($lockKey, 15)->block(10, function () use ($prefix, $date) {
            $last = TankQrcode::query()
                ->where('tank_code', 'like', $prefix.'%')
                ->orderByDesc('tank_code')
                ->value('tank_code');

            $next = self::nextSequenceFromLast($last, $prefix);

            if ($next > 9999) {
                throw new \RuntimeException('รหัสถังในวันนี้เต็มโควต้าแล้ว (สูงสุด 9999 ต่อวัน)');
            }

            return self::formatFromSequence($date, $next);
        });
    }

    public static function formatFromSequence(Carbon $date, int $sequence): string
    {
        return 'BIN-'.$date->format('ymd').str_pad((string) max(1, $sequence), 4, '0', STR_PAD_LEFT);
    }

    public static function nextSequenceFromLast(?string $lastCode, string $prefix): int
    {
        if (! is_string($lastCode) || ! preg_match('/^'.preg_quote($prefix, '/').'(\d{4})$/', $lastCode, $matches)) {
            return 1;
        }

        return (int) $matches[1] + 1;
    }
}
