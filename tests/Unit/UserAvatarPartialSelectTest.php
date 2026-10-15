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
}
