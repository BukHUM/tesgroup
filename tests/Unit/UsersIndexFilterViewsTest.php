<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UsersIndexFilterViewsTest extends TestCase
{
    #[Test]
    public function it_renders_work_route_multi_select_filter(): void
    {
        $html = view('partials.filter-multi-select', [
            'name' => 'work_route_ids',
            'fieldId' => 'users_work_route_ids',
            'label' => 'สายงาน',
            'placeholder' => 'ทุกสายงาน',
            'selected' => [12],
            'options' => [
                ['id' => 12, 'label' => 'ภาคกลาง → สาย 1'],
                ['id' => 34, 'label' => 'ภาคเหนือ → สาย 2'],
            ],
        ])->render();

        $this->assertStringContainsString('name="work_route_ids[]"', $html);
        $this->assertStringContainsString('data-filter-multi-select-search', $html);
        $this->assertStringContainsString('พิมพ์ค้นหาสายงาน', $html);
        $this->assertStringContainsString('value="12"', $html);
        $this->assertStringContainsString('ภาคกลาง → สาย 1', $html);
        $this->assertStringContainsString('data-filter-multi-select-checkbox', $html);
    }
}
