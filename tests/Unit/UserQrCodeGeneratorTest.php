<?php

namespace Tests\Unit;

use App\Services\UserQrCodeGenerator;
use Tests\TestCase;

class UserQrCodeGeneratorTest extends TestCase
{
    public function test_from_employee_code(): void
    {
        $generator = new UserQrCodeGenerator;

        $this->assertSame('EMP-EPM025', $generator->fromEmployeeCode('epm025'));
        $this->assertSame('EMP-ADMIN001', $generator->fromEmployeeCode(' admin001 '));
    }

    public function test_rejects_empty_employee_code(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new UserQrCodeGenerator)->fromEmployeeCode('   ');
    }

    public function test_rejects_invalid_characters(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new UserQrCodeGenerator)->fromEmployeeCode('bad code!');
    }

    public function test_normalize_strips_whitespace(): void
    {
        $this->assertSame('EPM025', UserQrCodeGenerator::normalizeEmployeeCode(" epm 025 \n"));
    }
}
