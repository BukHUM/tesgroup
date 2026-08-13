<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTripSequenceLock;
use PHPUnit\Framework\TestCase;

class MobileTripSequenceLockTest extends TestCase
{
    public function test_locks_later_trip_while_earlier_trip_is_open(): void
    {
        $rows = [
            $this->row(1, driverId: 10, tripNo: 1, status: 'pending'),
            $this->row(2, driverId: 10, tripNo: 2, status: 'pending'),
        ];

        (new MobileTripSequenceLock)->attach($rows);

        $this->assertFalse($rows[0]->trip_locked);
        $this->assertSame(1, $rows[0]->trip_no);
        $this->assertTrue($rows[1]->trip_locked);
        $this->assertSame('รอเที่ยว 1 เสร็จก่อน', $rows[1]->trip_lock_hint);
    }

    public function test_unlocks_next_trip_after_all_prior_hospital_checkouts(): void
    {
        $rows = [
            $this->row(1, driverId: 10, tripNo: 1, status: 'en_route_factory', checkedOutAt: '2026-08-13 10:00:00'),
            $this->row(2, driverId: 10, tripNo: 1, status: 'completed', completedAt: '2026-08-13 11:00:00'),
            $this->row(3, driverId: 10, tripNo: 2, status: 'pending'),
        ];

        (new MobileTripSequenceLock)->attach($rows);

        $this->assertFalse($rows[0]->trip_locked);
        $this->assertFalse($rows[1]->trip_locked);
        $this->assertFalse($rows[2]->trip_locked);
        $this->assertSame('', $rows[2]->trip_lock_hint);
    }

    public function test_only_trip_two_present_is_not_locked(): void
    {
        $rows = [
            $this->row(3, driverId: 10, tripNo: 2, status: 'pending'),
        ];

        (new MobileTripSequenceLock)->attach($rows);

        $this->assertFalse($rows[0]->trip_locked);
        $this->assertSame(2, $rows[0]->trip_no);
    }

    public function test_does_not_lock_a_later_trip_already_in_progress(): void
    {
        $rows = [
            $this->row(1, driverId: 10, tripNo: 1, status: 'pending'),
            $this->row(2, driverId: 10, tripNo: 2, status: 'in_progress', checkedInAt: '2026-08-13 09:00:00'),
        ];

        (new MobileTripSequenceLock)->attach($rows);

        $this->assertFalse($rows[1]->trip_locked);
    }

    public function test_sequences_trips_per_driver_and_date(): void
    {
        $rows = [
            $this->row(1, driverId: 10, tripNo: 1, status: 'pending', docDate: '2026-08-13'),
            $this->row(2, driverId: 10, tripNo: 2, status: 'pending', docDate: '2026-08-13'),
            $this->row(3, driverId: 11, tripNo: 2, status: 'pending', docDate: '2026-08-13'),
            $this->row(4, driverId: 10, tripNo: 2, status: 'pending', docDate: '2026-08-12'),
        ];

        (new MobileTripSequenceLock)->attach($rows);

        $this->assertTrue($rows[1]->trip_locked);
        $this->assertFalse($rows[2]->trip_locked);
        $this->assertFalse($rows[3]->trip_locked);
    }

    private function row(
        int $id,
        int $driverId,
        int $tripNo,
        string $status,
        string $docDate = '2026-08-13',
        ?string $checkedOutAt = null,
        ?string $completedAt = null,
        ?string $checkedInAt = null,
    ): object {
        return (object) [
            'id' => $id,
            'driver_id' => $driverId,
            'doc_date' => $docDate,
            'trip_no' => $tripNo,
            'status' => $status,
            'hospital_checked_out_at' => $checkedOutAt,
            'completed_at' => $completedAt,
            'checked_in_at' => $checkedInAt,
            'departure_started_at' => null,
        ];
    }
}
