<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

class UserAvatarPartialSelectTest extends TestCase
{
    public function test_web_avatar_url_is_null_when_user_img_was_not_selected(): void
    {
        // newFromBuilder + exists=true activates preventAccessingMissingAttributes guards.
        $user = (new User)->newFromBuilder([
            'id' => 1,
            'full_name' => 'ทดสอบ',
            'uname' => 'test',
            'user_code' => 'T001',
        ]);
        $user->exists = true;

        $this->assertArrayNotHasKey('user_img', $user->getAttributes());
        $this->assertNull($user->webAvatarUrl());
        $this->assertNull($user->avatarStorageMeta());
        $this->assertSame('ทดสอบ', $user->display_name);
        $this->assertSame('green', $user->status_color);
    }

    public function test_display_name_falls_back_without_full_name(): void
    {
        $user = (new User)->newFromBuilder([
            'id' => 2,
            'uname' => 'fallback',
            'user_code' => 'C002',
        ]);
        $user->exists = true;

        $this->assertSame('C002', $user->display_name);
    }

    public function test_department_ids_tolerates_missing_user_level_column(): void
    {
        $user = (new User)->newFromBuilder([
            'id' => 3,
            'full_name' => 'พนักงาน',
            'uname' => 'staff',
        ]);
        $user->exists = true;
        $user->setRelation('departments', collect());

        $this->assertSame([], $user->departmentIds());
    }

    public function test_department_ids_uses_user_level_when_selected(): void
    {
        $user = (new User)->newFromBuilder([
            'id' => 4,
            'full_name' => 'พนักงาน',
            'uname' => 'staff',
            'user_level' => 'D01',
        ]);
        $user->exists = true;
        $user->setRelation('departments', collect());

        $this->assertSame(['D01'], $user->departmentIds());
    }
}
