<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\StoreFeedbackReplyRequest;
use App\Models\FeedbackTicket;
use App\Support\FeedbackAttachmentRules;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class StoreFeedbackReplyRequestTest extends TestCase
{
    public function test_message_max_length_is_enforced(): void
    {
        $request = StoreFeedbackReplyRequest::create('/feedback/1/reply', 'POST', [
            'message' => str_repeat('x', 5001),
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make(
            $request->all(),
            ['message' => ['nullable', 'string', 'max:5000']],
            $request->messages()
        );

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('message', $validator->errors()->toArray());
    }

    public function test_attachment_rules_respect_loaded_relation_count(): void
    {
        $ticket = new FeedbackTicket;
        $ticket->id = 1;
        $ticket->setRelation('attachments', collect([1, 2]));

        $rules = FeedbackAttachmentRules::forTicket($ticket);

        $this->assertSame(['nullable', 'array', 'max:3'], $rules['attachments']);
    }
}
