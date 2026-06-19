<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UserQrBladeViewsTest extends TestCase
{
    public function test_form_qr_fields_renders_stored_qrcode(): void
    {
        $user = new User([
            'user_code' => 'epm025',
            'qrcode' => 'EMP-EPM025',
            'uname' => 'test.user',
        ]);

        $html = view('users.partials.form-qr-fields', [
            'user' => $user,
            'fc' => 'fc',
            'fl' => 'fl',
            'fe' => 'fe',
            'fh' => 'fh',
        ])->render();

        $this->assertStringContainsString('EMP-EPM025', $html);
        $this->assertStringContainsString('employee-qr-preview', $html);
    }

    public function test_form_qr_fields_preview_uses_employee_code_without_prefix(): void
    {
        $user = new User([
            'user_code' => 'epm025',
            'qrcode' => '',
            'uname' => 'EPM025',
        ]);

        $html = view('users.partials.form-qr-fields', [
            'user' => $user,
            'fc' => 'fc',
            'fl' => 'fl',
            'fe' => 'fe',
            'fh' => 'fh',
        ])->render();

        $this->assertStringContainsString('EPM025', $html);
        $this->assertStringNotContainsString('EMP-EPM025', $html);
    }

    public function test_form_qr_fields_create_mode_shows_hint(): void
    {
        $html = view('users.partials.form-qr-fields', ['user' => null])->render();

        $this->assertStringContainsString('data-is-create="1"', $html);
        $this->assertStringContainsString('employee-qr-preview-hint', $html);
    }
}
