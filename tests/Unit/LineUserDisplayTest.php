<?php

namespace Tests\Unit;

use App\Support\LineUserDisplay;
use Tests\TestCase;

class LineUserDisplayTest extends TestCase
{
    public function test_label_prefers_public_line_user_id(): void
    {
        $label = LineUserDisplay::label('U1234567890abcdef1234567890abcdef', 'PAITOON');

        $this->assertSame('PAITOON (U1234567890abcdef1234567890abcdef)', $label);
    }

    public function test_label_hides_long_internal_id_without_display_name(): void
    {
        $label = LineUserDisplay::label('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0', null);

        $this->assertNull($label);
    }

    public function test_label_uses_display_name_for_long_internal_id(): void
    {
        $label = LineUserDisplay::label('a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0', 'PAITOON PAIROR');

        $this->assertSame('PAITOON PAIROR', $label);
    }
}
