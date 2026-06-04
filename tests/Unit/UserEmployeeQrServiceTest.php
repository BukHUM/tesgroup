<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\UserEmployeeQrService;
use App\Services\UserQrCodeGenerator;
use Tests\TestCase;

class UserEmployeeQrServiceTest extends TestCase
{
    public function test_assign_if_empty_returns_existing_without_generating(): void
    {
        $generator = $this->createMock(UserQrCodeGenerator::class);
        $generator->expects($this->never())->method('fromEmployeeCode');

        $user = new User([
            'qrcode' => 'EMP-EPM005',
            'inactive' => 0,
        ]);
        $user->id = 99;

        $service = new UserEmployeeQrService($generator);

        $this->assertSame('EMP-EPM005', $service->assignIfEmpty($user));
    }

    public function test_unique_among_active_rule_is_configured(): void
    {
        $rule = UserEmployeeQrService::uniqueAmongActiveRule(12);

        $this->assertInstanceOf(\Illuminate\Validation\Rules\Unique::class, $rule);
    }
}
