<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateNotificationRulesRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateNotificationRulesRequestTest extends TestCase
{
    public function test_rules_payload_normalizes_enabled_checkboxes(): void
    {
        $request = UpdateNotificationRulesRequest::create('/settings/notifications/rules', 'POST', [
            'rules' => [
                'collection.completed' => [
                    'email' => ['enabled' => '1'],
                    'line' => [],
                ],
            ],
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());
        $this->assertFalse($validator->fails(), $validator->errors()->toJson());

        $payload = $request->rulesPayload();
        $this->assertTrue($payload['collection.completed']['email']['enabled']);
        $this->assertFalse($payload['collection.completed']['line']['enabled']);
    }
}
