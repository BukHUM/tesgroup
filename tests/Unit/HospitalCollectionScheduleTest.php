<?php

namespace Tests\Unit;

use App\Support\HospitalCollectionSchedule;
use Tests\TestCase;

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

    public function test_slot_with_check_in_only_is_valid(): void
    {
        $schedule = HospitalCollectionSchedule::empty();
        $schedule['days']['1']['enabled'] = true;
        $schedule['days']['1']['slots'] = [['from' => '09:00', 'to' => '']];

        $normalized = HospitalCollectionSchedule::normalize($schedule);
        $this->assertSame([['from' => '09:00', 'to' => '']], $normalized['days']['1']['slots']);
        $this->assertTrue(HospitalCollectionSchedule::hasEnabledSlots($normalized));

        $json = json_encode($schedule);
        $validated = HospitalCollectionSchedule::validateFromRequest($json);
        $this->assertSame('09:00', $validated['days']['1']['slots'][0]['from']);
        $this->assertSame('', $validated['days']['1']['slots'][0]['to']);
    }

    public function test_time_presets_includes_legacy_times_when_not_in_schedule(): void
    {
        $presets = HospitalCollectionSchedule::timePresetsForForm(null, '09:00', '17:00');

        $this->assertCount(1, $presets);
        $this->assertSame('09:00', $presets[0]['time_in']);
        $this->assertSame('17:00', $presets[0]['time_out']);
        $this->assertSame([], $presets[0]['days']);
    }

    public function test_slots_for_iso_weekday_and_label(): void
    {
        $schedule = HospitalCollectionSchedule::empty();
        $schedule['days']['3']['enabled'] = true;
        $schedule['days']['3']['slots'] = [
            ['from' => '08:00', 'to' => '10:00'],
            ['from' => '14:00', 'to' => '16:00'],
        ];

        $normalized = HospitalCollectionSchedule::normalize($schedule);
        $slots = HospitalCollectionSchedule::slotsForIsoWeekday($normalized, 3);

        $this->assertCount(2, $slots);
        $this->assertSame('08:00', $slots[0]['from']);
        $this->assertStringContainsString('08:00', HospitalCollectionSchedule::slotsLabelForIsoWeekday($normalized, 3));
        $this->assertSame([], HospitalCollectionSchedule::slotsForIsoWeekday($normalized, 2));
    }
}
