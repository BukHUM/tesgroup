<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;

class ThaiDateFormatter
{
    private const MONTHS = [
        1 => 'มกราคม',
        2 => 'กุมภาพันธ์',
        3 => 'มีนาคม',
        4 => 'เมษายน',
        5 => 'พฤษภาคม',
        6 => 'มิถุนายน',
        7 => 'กรกฎาคม',
        8 => 'สิงหาคม',
        9 => 'กันยายน',
        10 => 'ตุลาคม',
        11 => 'พฤศจิกายน',
        12 => 'ธันวาคม',
    ];

    public static function dateTime(?DateTimeInterface $value, bool $withTime = true): string
    {
        if ($value === null) {
            return '—';
        }

        $date = $value instanceof CarbonInterface
            ? $value->copy()->timezone('Asia/Bangkok')
            : \Carbon\Carbon::parse($value)->timezone('Asia/Bangkok');

        $text = $date->day.' '.(self::MONTHS[(int) $date->month] ?? '').' '.($date->year + 543);

        if ($withTime) {
            $text .= ' '.$date->format('H:i');
        }

        return $text;
    }

    public static function userDisplayName(?object $user): string
    {
        if ($user === null) {
            return '—';
        }

        $name = trim((string) ($user->full_name ?? ''));
        if ($name !== '') {
            return $name;
        }

        $uname = trim((string) ($user->uname ?? ''));

        return $uname !== '' ? $uname : '—';
    }
}
