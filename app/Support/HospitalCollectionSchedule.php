<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HospitalCollectionSchedule
{
    public const VERSION = 1;

    /** @var array<int, string> 1=จันทร์ … 7=อาทิตย์ */
    public const DAY_LABELS = [
        1 => 'จันทร์',
        2 => 'อังคาร',
        3 => 'พุธ',
        4 => 'พฤหัสบดี',
        5 => 'ศุกร์',
        6 => 'เสาร์',
        7 => 'อาทิตย์',
    ];

    /** @var array<int, string> */
    public const DAY_SHORT_LABELS = [
        1 => 'จ.',
        2 => 'อ.',
        3 => 'พ.',
        4 => 'พฤ.',
        5 => 'ศ.',
        6 => 'ส.',
        7 => 'อา.',
    ];

    public static function empty(): array
    {
        $days = [];
        foreach (array_keys(self::DAY_LABELS) as $day) {
            $days[(string) $day] = self::emptyDay();
        }

        return [
            'v' => self::VERSION,
            'remark' => '',
            'days' => $days,
        ];
    }

    public static function emptyDay(): array
    {
        return [
            'enabled' => false,
            'slots' => [],
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function fromJsonString(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            return null;
        }

        return self::normalize($decoded);
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    public static function normalize(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $base = self::empty();
        $base['remark'] = trim((string) ($data['remark'] ?? ''));

        $incomingDays = is_array($data['days'] ?? null) ? $data['days'] : [];
        foreach (array_keys(self::DAY_LABELS) as $day) {
            $key = (string) $day;
            $row = is_array($incomingDays[$key] ?? null) ? $incomingDays[$key] : [];
            $slots = [];
            foreach (is_array($row['slots'] ?? null) ? $row['slots'] : [] as $slot) {
                if (! is_array($slot)) {
                    continue;
                }
                $from = self::normalizeTime((string) ($slot['from'] ?? ''));
                $to = self::normalizeTime((string) ($slot['to'] ?? ''));
                if ($from === '') {
                    continue;
                }
                $slots[] = ['from' => $from, 'to' => $to];
            }

            $base['days'][$key] = [
                'enabled' => (bool) ($row['enabled'] ?? false),
                'slots' => $slots,
            ];
        }

        return $base;
    }

    /**
     * @throws ValidationException
     */
    public static function validateFromRequest(?string $json): ?array
    {
        if ($json === null || trim($json) === '') {
            return null;
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'collection_schedule' => ['รูปแบบตารางเวลาเข้าเก็บขนไม่ถูกต้อง'],
            ]);
        }

        $normalized = self::normalize($decoded);
        if ($normalized === null) {
            return null;
        }

        $errors = [];
        foreach ($normalized['days'] as $dayKey => $day) {
            $label = self::DAY_LABELS[(int) $dayKey] ?? $dayKey;
            if (! $day['enabled']) {
                continue;
            }
            if ($day['slots'] === []) {
                $errors[] = "วัน{$label}: กรุณาระบุช่วงเวลาอย่างน้อย 1 ช่วง";

                continue;
            }
            foreach ($day['slots'] as $i => $slot) {
                $validator = Validator::make($slot, [
                    'from' => ['required', 'date_format:H:i'],
                    'to' => ['nullable', 'date_format:H:i'],
                ], [
                    'from.required' => "วัน{$label} ช่วงที่ ".($i + 1).': กรุณาระบุเวลาเข้า',
                    'to.date_format' => "วัน{$label} ช่วงที่ ".($i + 1).': รูปแบบเวลาออกไม่ถูกต้อง',
                ]);
                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $message) {
                        $errors[] = $message;
                    }

                    continue;
                }
                $from = (string) ($slot['from'] ?? '');
                $to = (string) ($slot['to'] ?? '');
                if ($to !== '' && strcmp($to, $from) <= 0) {
                    $errors[] = "วัน{$label} ช่วงที่ ".($i + 1).': เวลาออกต้องหลังเวลาเข้า';
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'collection_schedule' => $errors,
            ]);
        }

        $remark = $normalized['remark'];
        if (mb_strlen($remark) > 500) {
            throw ValidationException::withMessages([
                'collection_schedule' => ['หมายเหตุเวลาเข้าเก็บขนยาวเกินไป (ไม่เกิน 500 ตัวอักษร)'],
            ]);
        }

        return $normalized;
    }

    public static function formatSlotRange(string $from, string $to = ''): string
    {
        $from = self::normalizeTime($from);
        $to = self::normalizeTime($to);
        if ($from === '') {
            return '';
        }

        return $to !== '' ? $from.' – '.$to : $from;
    }

    public static function toDisplayText(?array $schedule, ?string $legacyNote = null): string
    {
        if ($schedule === null) {
            return trim((string) $legacyNote);
        }

        $lines = [];
        foreach (array_keys(self::DAY_LABELS) as $day) {
            $key = (string) $day;
            $row = $schedule['days'][$key] ?? self::emptyDay();
            if (! ($row['enabled'] ?? false)) {
                continue;
            }
            $parts = [];
            foreach ($row['slots'] ?? [] as $slot) {
                $from = self::normalizeTime((string) ($slot['from'] ?? ''));
                $to = self::normalizeTime((string) ($slot['to'] ?? ''));
                if ($from !== '') {
                    $parts[] = self::formatSlotRange($from, $to);
                }
            }
            if ($parts === []) {
                continue;
            }
            $lines[] = (self::DAY_LABELS[$day] ?? $day).': '.implode(', ', $parts);
        }

        $remark = trim((string) ($schedule['remark'] ?? ''));
        if ($remark !== '') {
            $lines[] = 'หมายเหตุ: '.$remark;
        }

        if ($lines === [] && $legacyNote) {
            return trim($legacyNote);
        }

        return implode("\n", $lines);
    }

    /**
     * Structured rows for read-only UI (show page).
     *
     * @param  array<string, mixed>|null  $schedule
     * @return array{
     *     rows: list<array{day: int, label: string, short: string, slots: list<string>}>,
     *     remark: string,
     *     legacyNote: string,
     *     uniformSlots: string|null,
     *     hasContent: bool
     * }
     */
    public static function forDisplay(?array $schedule, ?string $legacyNote = null): array
    {
        $legacyNote = trim((string) $legacyNote);
        $rows = [];
        $remark = '';

        if ($schedule !== null) {
            foreach (array_keys(self::DAY_LABELS) as $day) {
                $key = (string) $day;
                $row = $schedule['days'][$key] ?? self::emptyDay();
                if (! ($row['enabled'] ?? false)) {
                    continue;
                }
                $slots = [];
                foreach ($row['slots'] ?? [] as $slot) {
                    $from = self::normalizeTime((string) ($slot['from'] ?? ''));
                    $to = self::normalizeTime((string) ($slot['to'] ?? ''));
                    if ($from !== '') {
                        $slots[] = self::formatSlotRange($from, $to);
                    }
                }
                if ($slots === []) {
                    continue;
                }
                $rows[] = [
                    'day' => $day,
                    'label' => self::DAY_LABELS[$day] ?? (string) $day,
                    'short' => self::DAY_SHORT_LABELS[$day] ?? (string) $day,
                    'slots' => $slots,
                ];
            }
            $remark = trim((string) ($schedule['remark'] ?? ''));
        }

        $uniformSlots = null;
        if (count($rows) >= 2) {
            $signatures = array_map(
                fn (array $row) => implode('|', $row['slots']),
                $rows
            );
            if (count(array_unique($signatures)) === 1) {
                $uniformSlots = $rows[0]['slots'];
            }
        }

        $hasContent = $rows !== [] || $remark !== '' || $legacyNote !== '';

        return [
            'rows' => $rows,
            'remark' => $remark,
            'legacyNote' => $legacyNote,
            'uniformSlots' => $uniformSlots,
            'hasContent' => $hasContent,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $schedule
     */
    public static function hasContent(?array $schedule, ?string $legacyNote = null): bool
    {
        return self::toDisplayText($schedule, $legacyNote) !== '';
    }

    /**
     * @param  array<string, mixed>|null  $schedule
     */
    public static function isEmpty(?array $schedule): bool
    {
        if ($schedule === null) {
            return true;
        }

        if (trim((string) ($schedule['remark'] ?? '')) !== '') {
            return false;
        }

        foreach (array_keys(self::DAY_LABELS) as $day) {
            $row = $schedule['days'][(string) $day] ?? self::emptyDay();
            if ($row['enabled'] ?? false) {
                return false;
            }
        }

        return true;
    }

    /**
     * มีวันเปิดใช้งานพร้อมช่วงเวลาเข้า–ออกอย่างน้อย 1 ช่วง
     */
    /**
     * Time slots for one ISO weekday (1 = Monday … 7 = Sunday).
     *
     * @return list<array{from: string, to: string}>
     */
    public static function slotsForIsoWeekday(?array $schedule, int $isoWeekday): array
    {
        if ($schedule === null || $isoWeekday < 1 || $isoWeekday > 7) {
            return [];
        }

        $row = $schedule['days'][(string) $isoWeekday] ?? self::emptyDay();
        if (! ($row['enabled'] ?? false)) {
            return [];
        }

        $slots = [];
        foreach ($row['slots'] ?? [] as $slot) {
            if (! is_array($slot)) {
                continue;
            }
            $from = self::normalizeTime((string) ($slot['from'] ?? ''));
            if ($from === '') {
                continue;
            }
            $to = self::normalizeTime((string) ($slot['to'] ?? ''));
            $slots[] = ['from' => $from, 'to' => $to];
        }

        return $slots;
    }

    /**
     * Human-readable slot text for mobile list (e.g. "08:00–10:00").
     */
    public static function slotsLabelForIsoWeekday(?array $schedule, int $isoWeekday): string
    {
        $parts = [];
        foreach (self::slotsForIsoWeekday($schedule, $isoWeekday) as $slot) {
            $parts[] = self::formatSlotRange($slot['from'], $slot['to']);
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<string, mixed>|null  $dayRow  One weekday: enabled + slots (from JSON_EXTRACT).
     */
    public static function hasEnabledSlotsForDay(?array $dayRow): bool
    {
        return self::slotsFromDayRow($dayRow) !== [];
    }

    /**
     * @param  array<string, mixed>|null  $dayRow
     */
    public static function slotsLabelFromDayRow(?array $dayRow): string
    {
        $parts = [];
        foreach (self::slotsFromDayRow($dayRow) as $slot) {
            $parts[] = self::formatSlotRange($slot['from'], $slot['to']);
        }

        return implode(', ', $parts);
    }

    /**
     * @param  array<string, mixed>|null  $dayRow
     * @return array<int, array{from: string, to: string}>
     */
    public static function slotsFromDayRow(?array $dayRow): array
    {
        if ($dayRow === null || ! ($dayRow['enabled'] ?? false)) {
            return [];
        }

        $slots = [];
        foreach ($dayRow['slots'] ?? [] as $slot) {
            if (! is_array($slot)) {
                continue;
            }
            $from = self::normalizeTime((string) ($slot['from'] ?? ''));
            if ($from === '') {
                continue;
            }
            $to = self::normalizeTime((string) ($slot['to'] ?? ''));
            $slots[] = ['from' => $from, 'to' => $to];
        }

        return $slots;
    }

    public static function hasEnabledSlots(?array $schedule): bool
    {
        if ($schedule === null) {
            return false;
        }

        foreach (array_keys(self::DAY_LABELS) as $day) {
            $row = $schedule['days'][(string) $day] ?? self::emptyDay();
            if (! ($row['enabled'] ?? false)) {
                continue;
            }
            foreach ($row['slots'] ?? [] as $slot) {
                if (! is_array($slot)) {
                    continue;
                }
                $from = self::normalizeTime((string) ($slot['from'] ?? ''));
                $to = self::normalizeTime((string) ($slot['to'] ?? ''));
                if ($from !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    public static function normalizeTime(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $value, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }
        if (preg_match('/^\d{4}$/', $value)) {
            return substr($value, 0, 2).':'.substr($value, 2, 2);
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public static function forForm(?array $stored): array
    {
        if ($stored !== null) {
            return $stored;
        }

        return self::empty();
    }

    /**
     * ช่วงเวลาที่เลือกได้ในฟอร์มบันทึกรายการ (รวมช่วงซ้ำตามเวลาเข้า–ออก)
     *
     * @return list<array{time_in: string, time_out: string, label: string, detail: string, days: list<int>}>
     */
    public static function timePresetsForForm(?array $schedule, ?string $legacyTimeIn = null, ?string $legacyTimeOut = null): array
    {
        /** @var array<string, array{time_in: string, time_out: string, days: list<int>}> $byKey */
        $byKey = [];

        if ($schedule !== null) {
            foreach (array_keys(self::DAY_LABELS) as $day) {
                $key = (string) $day;
                $row = $schedule['days'][$key] ?? self::emptyDay();
                if (! ($row['enabled'] ?? false)) {
                    continue;
                }
                foreach ($row['slots'] ?? [] as $slot) {
                    if (! is_array($slot)) {
                        continue;
                    }
                    $from = self::normalizeTime((string) ($slot['from'] ?? ''));
                    $to = self::normalizeTime((string) ($slot['to'] ?? ''));
                    if ($from === '') {
                        continue;
                    }
                    $slotKey = $from.'|'.$to;
                    if (! isset($byKey[$slotKey])) {
                        $byKey[$slotKey] = [
                            'time_in' => $from,
                            'time_out' => $to,
                            'days' => [],
                        ];
                    }
                    if (! in_array($day, $byKey[$slotKey]['days'], true)) {
                        $byKey[$slotKey]['days'][] = $day;
                    }
                }
            }
        }

        $presets = [];
        foreach ($byKey as $row) {
            sort($row['days']);
            $dayLabels = array_map(
                static fn (int $d) => self::DAY_SHORT_LABELS[$d] ?? (string) $d,
                $row['days']
            );
            $presets[] = [
                'time_in' => $row['time_in'],
                'time_out' => $row['time_out'],
                'label' => self::formatSlotRange($row['time_in'], $row['time_out']),
                'detail' => implode(', ', $dayLabels),
                'days' => $row['days'],
            ];
        }

        usort($presets, static fn (array $a, array $b) => strcmp($a['time_in'].$a['time_out'], $b['time_in'].$b['time_out']));

        $legacyIn = self::normalizeTime((string) $legacyTimeIn);
        $legacyOut = self::normalizeTime((string) $legacyTimeOut);
        if ($legacyIn !== '' || $legacyOut !== '') {
            $duplicate = false;
            foreach ($presets as $preset) {
                if ($preset['time_in'] === $legacyIn && $preset['time_out'] === $legacyOut) {
                    $duplicate = true;
                    break;
                }
            }
            if (! $duplicate) {
                array_unshift($presets, [
                    'time_in' => $legacyIn,
                    'time_out' => $legacyOut,
                    'label' => ($legacyIn !== '' ? $legacyIn : '—').' – '.($legacyOut !== '' ? $legacyOut : '—'),
                    'detail' => 'เวลาเข้า–ออกในข้อมูลโรงพยาบาล',
                    'days' => [],
                ]);
            }
        }

        return $presets;
    }
}
