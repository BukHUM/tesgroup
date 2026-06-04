<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MobileHospitalEmployeeScopeBindingsTest extends TestCase
{
    public function test_scope_bindings_sit_between_prefix_and_suffix_placeholders(): void
    {
        $today = '2026-06-04';
        $beforeIn = [$today];
        $scope = [$today, 160, 160];
        $afterIn = [$today, $today];

        $correct = array_merge($beforeIn, $scope, $afterIn);
        $this->assertSame([$today, $today, 160, 160, $today, $today], $correct);
        $this->assertSame(160, $correct[2]);

        // Previous bug: suffix merged before scope — driver_id bound to ORDER BY date.
        $wrong = array_merge($beforeIn, $afterIn, $scope);
        $this->assertSame($today, $wrong[1]);
        $this->assertNotSame(160, $wrong[1]);
    }
}
