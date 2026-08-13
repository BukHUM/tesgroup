<?php

namespace App\Services\Mobile;

use App\Models\Transaction;

/**
 * ล็อกเที่ยวถัดไปจนกว่าคนขับจะเช็คเอาท์ครบทุก รพ. ของเที่ยวก่อนหน้าในวันนั้น
 */
class MobileTripSequenceLock
{
    /**
     * @param  array<int, object>  $out
     */
    public function attach(array $out): void
    {
        $currentByKey = [];
        foreach ($out as $item) {
            if (! $this->isTripStillOpen($item)) {
                continue;
            }
            $key = $this->groupKey($item);
            if ($key === null) {
                continue;
            }
            $trip = $this->tripNo($item);
            if (! isset($currentByKey[$key]) || $trip < $currentByKey[$key]) {
                $currentByKey[$key] = $trip;
            }
        }

        foreach ($out as $item) {
            $trip = $this->tripNo($item);
            $item->trip_no = $trip;
            $item->trip_locked = false;
            $item->trip_lock_hint = '';

            if ($this->alreadyStartedOrFinished($item)) {
                continue;
            }

            $key = $this->groupKey($item);
            if ($key === null) {
                continue;
            }

            $current = $currentByKey[$key] ?? $trip;
            if ($trip > $current) {
                $item->trip_locked = true;
                $item->trip_lock_hint = 'รอเที่ยว '.$current.' เสร็จก่อน';
            }
        }
    }

    private function tripNo(object $item): int
    {
        return Transaction::normalizeTripNo($item->trip_no ?? Transaction::TRIP_NO_MIN);
    }

    private function groupKey(object $item): ?string
    {
        $docDate = substr(trim((string) ($item->doc_date ?? '')), 0, 10);
        if ($docDate === '') {
            return null;
        }
        $driverId = (int) ($item->driver_id ?? 0);

        return $driverId.'|'.$docDate;
    }

    private function isTripStillOpen(object $item): bool
    {
        if ($this->hasTimestamp($item->hospital_checked_out_at ?? null)) {
            return false;
        }
        if ($this->hasTimestamp($item->completed_at ?? null)) {
            return false;
        }
        $status = strtolower(trim((string) ($item->status ?? '')));

        return ! in_array($status, ['en_route_factory', 'completed'], true);
    }

    private function alreadyStartedOrFinished(object $item): bool
    {
        if ($this->hasTimestamp($item->departure_started_at ?? null)
            || $this->hasTimestamp($item->checked_in_at ?? null)
            || $this->hasTimestamp($item->hospital_checked_out_at ?? null)
            || $this->hasTimestamp($item->completed_at ?? null)) {
            return true;
        }
        $status = strtolower(trim((string) ($item->status ?? '')));

        return in_array($status, ['departing', 'in_progress', 'en_route_factory', 'completed'], true);
    }

    private function hasTimestamp(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }
        $raw = trim((string) $value);

        return $raw !== '' && $raw !== 'null' && $raw !== '0';
    }
}
