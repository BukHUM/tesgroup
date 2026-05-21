<?php

namespace App\Services;

use App\Support\HospitalCollectionSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class TransactionRecurrenceService
{
    public const FREQUENCIES = ['daily', 'weekly', 'biweekly', 'monthly', 'flexible'];

    public const MAX_OCCURRENCES = 366;

    /**
     * @return array<int, string> ISO date strings (Y-m-d), including the start date
     */
    public function buildDocDates(
        CarbonInterface $start,
        string $frequency,
        CarbonInterface $repeatUntil,
        ?CarbonInterface $contractEnd = null,
    ): array {
        if (! in_array($frequency, self::FREQUENCIES, true)) {
            return [$start->toDateString()];
        }

        $end = $repeatUntil->copy()->startOfDay();
        if ($contractEnd !== null) {
            $contractCap = $contractEnd->copy()->startOfDay();
            if ($contractCap->lt($end)) {
                $end = $contractCap;
            }
        }

        if ($end->lt($start)) {
            return [];
        }

        $dates = [];
        $cursor = $start->copy()->startOfDay();
        $guard = 0;

        while ($cursor->lte($end) && $guard < self::MAX_OCCURRENCES) {
            $dates[] = $cursor->toDateString();
            $guard++;

            $cursor = match ($frequency) {
                'daily' => $cursor->addDay(),
                'weekly' => $cursor->addWeek(),
                'biweekly' => $cursor->addWeeks(2),
                'monthly' => $cursor->addMonthNoOverflow(),
                default => $cursor->addDay(),
            };
        }

        return $dates;
    }

    /**
     * Suggest repeat-until default from hospital contract (capped).
     */
    public function defaultRepeatUntil(CarbonInterface $docDate, ?CarbonInterface $contractEnd): Carbon
    {
        if ($contractEnd !== null && $contractEnd->gte($docDate)) {
            return $contractEnd->copy()->startOfDay();
        }

        return $docDate->copy()->startOfDay()->addMonths(3);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validateFlexibleSchedule(?string $json): array
    {
        try {
            $normalized = HospitalCollectionSchedule::validateFromRequest($json);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            if (isset($errors['collection_schedule'])) {
                throw ValidationException::withMessages([
                    'repeat_schedule' => $errors['collection_schedule'],
                ]);
            }
            throw $e;
        }

        if ($normalized === null || ! $this->scheduleHasSlots($normalized)) {
            throw ValidationException::withMessages([
                'repeat_schedule' => ['กรุณาเลือกอย่างน้อยหนึ่งวันและระบุช่วงเวลาเข้าเก็บขน'],
            ]);
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $schedule
     * @return list<array{doc_date: string, time_in: string, time_out: string}>
     */
    public function buildOccurrencesFromFlexibleSchedule(
        CarbonInterface $start,
        CarbonInterface $repeatUntil,
        array $schedule,
        ?CarbonInterface $contractEnd = null,
    ): array {
        $end = $repeatUntil->copy()->startOfDay();
        if ($contractEnd !== null) {
            $contractCap = $contractEnd->copy()->startOfDay();
            if ($contractCap->lt($end)) {
                $end = $contractCap;
            }
        }

        if ($end->lt($start)) {
            return [];
        }

        $occurrences = [];
        $cursor = $start->copy()->startOfDay();
        $guard = 0;

        while ($cursor->lte($end) && $guard < self::MAX_OCCURRENCES) {
            $dayKey = (string) $cursor->dayOfWeekIso;
            $day = $schedule['days'][$dayKey] ?? HospitalCollectionSchedule::emptyDay();
            if ($day['enabled'] ?? false) {
                foreach ($day['slots'] ?? [] as $slot) {
                    $from = HospitalCollectionSchedule::normalizeTime((string) ($slot['from'] ?? ''));
                    $to = HospitalCollectionSchedule::normalizeTime((string) ($slot['to'] ?? ''));
                    if ($from === '' || $to === '') {
                        continue;
                    }
                    $occurrences[] = [
                        'doc_date' => $cursor->toDateString(),
                        'time_in' => $from,
                        'time_out' => $to,
                    ];
                    if (count($occurrences) >= self::MAX_OCCURRENCES) {
                        break 2;
                    }
                }
            }
            $cursor->addDay();
            $guard++;
        }

        return $occurrences;
    }

    /**
     * @param  array<string, mixed>  $schedule
     */
    private function scheduleHasSlots(array $schedule): bool
    {
        foreach (array_keys(HospitalCollectionSchedule::DAY_LABELS) as $day) {
            $row = $schedule['days'][(string) $day] ?? HospitalCollectionSchedule::emptyDay();
            if (! ($row['enabled'] ?? false)) {
                continue;
            }
            foreach ($row['slots'] ?? [] as $slot) {
                $from = HospitalCollectionSchedule::normalizeTime((string) ($slot['from'] ?? ''));
                $to = HospitalCollectionSchedule::normalizeTime((string) ($slot['to'] ?? ''));
                if ($from !== '' && $to !== '') {
                    return true;
                }
            }
        }

        return false;
    }
}
