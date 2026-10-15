<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreFeedbackRequest;
use App\Support\FeedbackAttachmentRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class StoreFeedbackRequestTest extends TestCase
{
    public function test_rejects_missing_subject_and_type(): void
    {
        $request = StoreFeedbackRequest::create('/feedback/store', 'POST', [
            'body' => '<p>hello</p>',
        ]);
        $request->setContainer($this->app);

        $rules = $request->rules();
        unset($rules['attachments'], $rules['attachments.*']);

        $validator = Validator::make($request->all(), $rules, $request->messages());

        $this->assertTrue($validator->fails());
        $errors = $validator->errors()->toArray();
        $this->assertArrayHasKey('type', $errors);
        $this->assertArrayHasKey('subject', $errors);
    }

    public function test_strips_embedded_images_in_prepare(): void
    {
        $request = StoreFeedbackRequest::create('/feedback/store', 'POST', [
            'type' => 'bug',
            'subject' => 'หัวข้อ',
            'body' => '<p>ok</p><img src="data:image/png;base64,aaa">',
        ]);
        $request->setContainer($this->app);

        $method = new \ReflectionMethod(StoreFeedbackRequest::class, 'prepareForValidation');
        $method->invoke($request);

        $this->assertStringNotContainsString('data:image', (string) $request->input('body'));
    }

    public function test_attachment_rules_cap_remaining_slots(): void
    {
        $rules = FeedbackAttachmentRules::forTicket(null);

        $this->assertSame(['nullable', 'array', 'max:5'], $rules['attachments']);
    }
}
