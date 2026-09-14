<?php

namespace Tests\Unit;

use App\Support\PortalSyncState;
use App\Support\TransactionListStatus;
use PHPUnit\Framework\TestCase;

class TransactionListStatusTest extends TestCase
{
    public function test_has_operational_activity_when_departing(): void
    {
        $row = (object) [
            'departure_started_at' => '2026-05-23 08:00:00',
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_has_operational_activity_when_checked_in(): void
    {
        $row = (object) [
            'departure_started_at' => null,
            'checked_in_at' => '2026-05-23 09:00:00',
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_has_no_operational_activity_when_pending(): void
    {
        $row = (object) [
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertFalse(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_pending_status_label_for_today_without_activity(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);

        $this->assertSame('pending', $status['key']);
        $this->assertSame('รอเก็บขน', $status['label']);
    }

    public function test_scheduled_future_label_is_nued_gep_khon(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDays(3)->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);

        $this->assertSame('scheduled', $status['key']);
        $this->assertSame('นัดเก็บขน', $status['label']);
    }

    public function test_portal_list_badge_uses_collection_label_not_sync_before_start(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->addDays(3)->format('Y-m-d'),
            'departure_started_at' => null,
            'checked_in_at' => null,
            'completed_at' => null,
        ];

        $badge = TransactionListStatus::portalListBadge($row, PortalSyncState::AWAITING_EVIDENCE);

        $this->assertSame('นัดเก็บขน', $badge['label']);
        $this->assertStringContainsString('portal-txn-badge--scheduled', $badge['badge_class']);
    }

    public function test_departing_status_not_pending(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHour()->toDateTimeString(),
            'checked_in_at' => null,
            'completed_at' => null,
            'line_near_arrival_sent_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);

        $this->assertSame('departing', $status['key']);
        $this->assertTrue(TransactionListStatus::hasOperationalActivity($row));
    }

    public function test_en_route_factory_after_hospital_checkout(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHours(3)->toDateTimeString(),
            'checked_in_at' => now()->subHours(2)->toDateTimeString(),
            'hospital_checked_out_at' => now()->subHour()->toDateTimeString(),
            'completed_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);
        $phase = TransactionListStatus::resolveOperationalPhase($row);

        $this->assertSame('en_route_factory', $status['key']);
        $this->assertSame('กำลังส่งไปยังศูนย์กำจัด', $status['label']);
        $this->assertSame('en_route_factory', $phase['key']);
        $this->assertFalse(TransactionListStatus::canFinishAtFactory($row));
        $this->assertFalse(TransactionListStatus::canCheckOutHospital($row));
    }

    public function test_factory_checked_in_after_factory_checkin(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHours(3)->toDateTimeString(),
            'checked_in_at' => now()->subHours(2)->toDateTimeString(),
            'hospital_checked_out_at' => now()->subHour()->toDateTimeString(),
            'factory_checked_in_at' => now()->subMinutes(30)->toDateTimeString(),
            'completed_at' => null,
        ];

        $status = TransactionListStatus::resolve($row);
        $phase = TransactionListStatus::resolveOperationalPhase($row);

        $this->assertSame('factory_checked_in', $status['key']);
        $this->assertSame('เช็คอินที่โรงกำจัด', $status['label']);
        $this->assertSame('factory_checked_in', $phase['key']);
        $this->assertTrue(TransactionListStatus::canFinishAtFactory($row));
        $this->assertFalse(TransactionListStatus::isEnRouteToFactory($row));
    }

    public function test_pending_approval_after_factory_weighing_complete(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHours(3)->toDateTimeString(),
            'checked_in_at' => now()->subHours(2)->toDateTimeString(),
            'hospital_checked_out_at' => now()->subHour()->toDateTimeString(),
            'factory_checked_in_at' => now()->subMinutes(30)->toDateTimeString(),
            'completed_at' => null,
            'factory_weighing_complete' => true,
        ];

        $status = TransactionListStatus::resolve($row);
        $phase = TransactionListStatus::resolveOperationalPhase($row);

        $this->assertSame('pending_approval', $status['key']);
        $this->assertSame('รออนุมัติ', $status['label']);
        $this->assertSame('pending_approval', $phase['key']);
        $this->assertTrue(TransactionListStatus::isPendingFactoryApproval($row));
        $this->assertTrue(TransactionListStatus::canFinishAtFactory($row));
    }

    public function test_en_route_cannot_finish_until_factory_checkin(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'departure_started_at' => now()->subHours(3)->toDateTimeString(),
            'checked_in_at' => now()->subHours(2)->toDateTimeString(),
            'hospital_checked_out_at' => now()->subHour()->toDateTimeString(),
            'factory_checked_in_at' => null,
            'completed_at' => null,
        ];

        $this->assertFalse(TransactionListStatus::canFinishAtFactory($row));
    }

    public function test_mobile_stats_in_progress_when_departing(): void
    {
        $row = (object) [
            'departure_started_at' => now()->subHour()->toDateTimeString(),
            'checked_in_at' => null,
            'hospital_checked_out_at' => null,
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::isMobileStatsInProgress($row));
        $this->assertFalse(TransactionListStatus::isMobileStatsRemaining($row));
        $this->assertFalse(TransactionListStatus::isMobileStatsCompleted($row));
    }

    public function test_mobile_stats_completed_only_when_factory_done(): void
    {
        $row = (object) [
            'departure_started_at' => now()->subHours(2)->toDateTimeString(),
            'checked_in_at' => now()->subHour()->toDateTimeString(),
            'time_out' => now()->toDateTimeString(),
            'completed_at' => now()->toDateTimeString(),
        ];

        $this->assertTrue(TransactionListStatus::isMobileStatsCompleted($row));
        $this->assertFalse(TransactionListStatus::isMobileStatsInProgress($row));
    }

    public function test_mobile_stats_treats_driver_weigh_complete_as_completed(): void
    {
        $row = (object) [
            'departure_started_at' => now()->subHours(2)->toDateTimeString(),
            'checked_in_at' => now()->subHour()->toDateTimeString(),
            'hospital_checked_out_at' => now()->subMinutes(30)->toDateTimeString(),
            'completed_at' => null,
            'factory_weighing_complete' => true,
        ];

        $this->assertTrue(TransactionListStatus::isMobileStatsCompleted($row));
        $this->assertFalse(TransactionListStatus::isMobileStatsInProgress($row));
        $this->assertFalse(TransactionListStatus::isMobileStatsRemaining($row));
    }

    public function test_can_check_out_hospital_after_check_in(): void
    {
        $row = (object) [
            'inactive' => 0,
            'doc_date' => now()->format('Y-m-d'),
            'checked_in_at' => now()->toDateTimeString(),
            'hospital_checked_out_at' => null,
            'completed_at' => null,
        ];

        $this->assertTrue(TransactionListStatus::canCheckOutHospital($row));
        $this->assertFalse(TransactionListStatus::canFinishAtFactory($row));
    }

    public function test_doc_date_ymd_accepts_string_and_datetime(): void
    {
        $this->assertSame(
            '2026-06-14',
            TransactionListStatus::docDateYmd((object) ['doc_date' => '2026-06-14 00:00:00'])
        );
        $this->assertSame(
            '2026-06-14',
            TransactionListStatus::docDateYmd((object) ['doc_date' => new \DateTimeImmutable('2026-06-14')])
        );
        $this->assertNull(TransactionListStatus::docDateYmd((object) ['doc_date' => null]));
    }

    public function test_can_print_operational_documents_requires_departure_and_hospital_checkout(): void
    {
        $pending = (object) [
            'departure_started_at' => null,
            'hospital_checked_out_at' => null,
        ];
        $departingOnly = (object) [
            'departure_started_at' => '2026-09-14 08:00:00',
            'hospital_checked_out_at' => null,
        ];
        $checkedOut = (object) [
            'departure_started_at' => '2026-09-14 08:00:00',
            'hospital_checked_out_at' => '2026-09-14 10:30:00',
        ];
        $checkoutWithoutDeparture = (object) [
            'departure_started_at' => null,
            'hospital_checked_out_at' => '2026-09-14 10:30:00',
        ];

        $this->assertFalse(TransactionListStatus::canPrintOperationalDocuments($pending));
        $this->assertFalse(TransactionListStatus::canPrintOperationalDocuments($departingOnly));
        $this->assertFalse(TransactionListStatus::canPrintOperationalDocuments($checkoutWithoutDeparture));
        $this->assertTrue(TransactionListStatus::canPrintOperationalDocuments($checkedOut));
    }
}
