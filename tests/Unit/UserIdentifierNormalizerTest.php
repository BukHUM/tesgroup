<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\UserIdentifierNormalizer;
use PHPUnit\Framework\TestCase;

class UserIdentifierNormalizerTest extends TestCase
{
    public function test_uname_is_uppercased_and_trimmed(): void
    {
        $this->assertSame('TESD282', UserIdentifierNormalizer::uname('  tesd282 '));
    }

    public function test_user_code_is_uppercased_and_trimmed(): void
    {
        $this->assertSame('EPM025', UserIdentifierNormalizer::userCode('epm025'));
        $this->assertNull(UserIdentifierNormalizer::userCode('   '));
    }

    public function test_user_model_mutator_uppercases_on_set(): void
    {
        $user = new User;
        $user->uname = 'tesd282';
        $user->user_code = 'epm025';

        $this->assertSame('TESD282', $user->uname);
        $this->assertSame('EPM025', $user->user_code);
    }
}
