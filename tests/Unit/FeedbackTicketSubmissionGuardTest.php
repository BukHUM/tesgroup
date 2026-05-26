<?php

namespace Tests\Unit;

use App\Services\FeedbackTicketSubmissionGuard;
use Tests\TestCase;

class FeedbackTicketSubmissionGuardTest extends TestCase
{
    private FeedbackTicketSubmissionGuard $guard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->guard = new FeedbackTicketSubmissionGuard;
    }

    public function test_content_fingerprint_is_stable_for_same_input(): void
    {
        $body = '<p>ทดสอบ   ข้อความ</p>';

        $a = $this->guard->contentFingerprint(1, 'feature', 'หัวข้อ', $body);
        $b = $this->guard->contentFingerprint(1, 'feature', 'หัวข้อ', $body);

        $this->assertSame($a, $b);
    }

    public function test_content_fingerprint_differs_when_body_changes(): void
    {
        $a = $this->guard->contentFingerprint(1, 'feature', 'หัวข้อ', '<p>แบบ A</p>');
        $b = $this->guard->contentFingerprint(1, 'feature', 'หัวข้อ', '<p>แบบ B</p>');

        $this->assertNotSame($a, $b);
    }

    public function test_body_plain_hash_ignores_html_whitespace_differences(): void
    {
        $a = $this->guard->bodyPlainHash('<p>hello   world</p>');
        $b = $this->guard->bodyPlainHash("<p>hello\n\nworld</p>");

        $this->assertSame($a, $b);
    }

    public function test_normalize_subject_is_case_insensitive(): void
    {
        $this->assertSame(
            $this->guard->normalizeSubject('ABC'),
            $this->guard->normalizeSubject('abc')
        );
    }
}
