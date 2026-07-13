<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileListPagination;
use Illuminate\Http\Request;
use Tests\TestCase;

class MobileListPaginationTest extends TestCase
{
    public function test_meta_has_more(): void
    {
        $p = new MobileListPagination(1, 40);
        $meta = $p->meta(100);
        $this->assertTrue($meta['has_more']);
        $this->assertSame(3, $meta['last_page']);
    }

    public function test_from_request_clamps_per_page(): void
    {
        $req = Request::create('/', 'POST', ['page' => '2', 'per_page' => '900']);
        $p = MobileListPagination::fromRequest($req);
        $this->assertSame(2, $p->page);
        $this->assertSame(500, $p->perPage);
        $this->assertSame(500, $p->offset());
    }

    public function test_from_request_allows_large_backlog_page(): void
    {
        $req = Request::create('/', 'POST', ['page' => '1', 'per_page' => '240']);
        $p = MobileListPagination::fromRequest($req);
        $this->assertSame(1, $p->page);
        $this->assertSame(240, $p->perPage);
    }
}
