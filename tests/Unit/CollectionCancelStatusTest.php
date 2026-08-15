<?php

namespace Tests\Unit;

use App\Support\CollectionCancelStatus;
use PHPUnit\Framework\TestCase;

class CollectionCancelStatusTest extends TestCase
{
    public function test_index_list_badge_for_pending_request(): void
    {
        $badge = CollectionCancelStatus::indexListBadge([
            'status' => CollectionCancelStatus::PENDING,
            'reason_label' => 'ลูกค้าไม่อยู่',
        ]);

        $this->assertNotNull($badge);
        $this->assertSame(CollectionCancelStatus::PENDING, $badge['key']);
        $this->assertSame('ขอยกเลิก · รออนุมัติ', $badge['label']);
        $this->assertSame('ลูกค้าไม่อยู่', $badge['title']);
        $this->assertStringContainsString('rose', $badge['badge_class']);
    }

    public function test_index_list_badge_for_rejected_request(): void
    {
        $badge = CollectionCancelStatus::indexListBadge([
            'status' => CollectionCancelStatus::REJECTED,
            'reason_label' => 'เก็บไม่ได้',
            'reject_reason' => 'ยังมีขยะ',
        ]);

        $this->assertNotNull($badge);
        $this->assertSame(CollectionCancelStatus::REJECTED, $badge['key']);
        $this->assertSame('ขอยกเลิก · ปฏิเสธ', $badge['label']);
        $this->assertStringContainsString('ปฏิเสธ: ยังมีขยะ', (string) $badge['title']);
    }

    public function test_index_list_badge_hidden_when_approved_or_withdrawn(): void
    {
        $this->assertNull(CollectionCancelStatus::indexListBadge([
            'status' => CollectionCancelStatus::APPROVED,
        ]));
        $this->assertNull(CollectionCancelStatus::indexListBadge([
            'status' => CollectionCancelStatus::WITHDRAWN,
        ]));
        $this->assertNull(CollectionCancelStatus::indexListBadge(null));
    }
}
