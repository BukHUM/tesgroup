<?php

namespace Tests\Unit;

use App\Support\HospitalCollectionSchedule;
use PHPUnit\Framework\TestCase;

class HospitalCollectionScheduleTest extends TestCase
{
    public function test_time_presets_from_weekly_schedule(): void
    {
        $schedule = HospitalCollectionSchedule::empty();
        foreach ([1, 3, 5, 7] as $day) {
            $key = (string) $day;
            $schedule['days'][$key]['enabled'] = true;
            $schedule['days'][$key]['slots'] = [
                ['from' => '10:00', 'to' => '11:00'],
            ];
        }

        $presets = HospitalCollectionSchedule::timePresetsForForm($schedule, null, null);

        $this->assertCount(1, $presets);
        $this->assertSame('10:00', $presets[0]['time_in']);
        $this->assertSame('11:00', $presets[0]['time_out']);
        $this->assertSame([1, 3, 5, 7], $presets[0]['days']);
    }

    public function test_has_enabled_slots(): void
    {
        $schedule = HospitalCollectionSchedule::empty();
        $this->assertFalse(HospitalCollectionSchedule::hasEnabledSlots($schedule));
        $schedule['days']['1']['enabled'] = true;
        $schedule['days']['1']['slots'] = [['from' => '09:00', 'to' => '11:00']];
        $this->assertTrue(HospitalCollectionSchedule::hasEnabledSlots($schedule));
    }

    public function test_time_presets_includes_legacy_times_when_not_in_schedule(): void
    {
        $presets = HospitalCollectionSchedule::timePresetsForForm(null, '09:00', '17:00');

        $this->assertCount(1, $presets);
        $this->assertSame('09:00', $presets[0]['time_in']);
        $this->assertSame('17:00', $presets[0]['time_out']);
        $this->assertSame([], $presets[0]['days']);
    }
}
