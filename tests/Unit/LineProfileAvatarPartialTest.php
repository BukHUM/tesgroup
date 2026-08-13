<?php

namespace Tests\Unit;

use Tests\TestCase;

class LineProfileAvatarPartialTest extends TestCase
{
    public function test_avatar_partial_renders_lightbox_trigger_and_no_referrer_image(): void
    {
        $html = view('hospitals.partials.line-profile-avatar', [
            'src' => 'https://sprofile.line-scdn.net/0hExamplePicture',
            'title' => 'คุณสมชาย',
            'size' => 'h-9 w-9',
        ])->render();

        $this->assertStringContainsString('line-profile-lightbox', $html);
        $this->assertStringContainsString('data-lightbox-src="https://sprofile.line-scdn.net/0hExamplePicture"', $html);
        $this->assertStringContainsString('referrerpolicy="no-referrer"', $html);
        $this->assertStringContainsString('คลิกดูรูปใหญ่', $html);
    }

    public function test_line_ids_view_includes_lightbox_init(): void
    {
        $path = resource_path('views/hospitals/line-ids.blade.php');

        $this->assertFileExists($path);
        $this->assertStringContainsString(
            "hospitals.partials.line-profile-lightbox-init",
            (string) file_get_contents($path)
        );
    }
}
