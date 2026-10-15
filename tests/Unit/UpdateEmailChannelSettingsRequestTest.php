<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Requests\UpdateEmailChannelSettingsRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

final class UpdateEmailChannelSettingsRequestTest extends TestCase
{
    public function test_smtp_without_host_fails(): void
    {
        $request = UpdateEmailChannelSettingsRequest::create('/settings/notifications/email', 'POST', [
            'mailer' => 'smtp',
            'host' => '',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), [], $request->attributes());
        $request->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('host', $validator->errors()->toArray());
    }

    public function test_log_mailer_accepts_empty_host(): void
    {
        $request = UpdateEmailChannelSettingsRequest::create('/settings/notifications/email', 'POST', [
            'mailer' => 'log',
            'from_address' => 'ops@example.test',
        ]);
        $request->setContainer($this->app);

        $validator = Validator::make($request->all(), $request->rules(), [], $request->attributes());
        $request->withValidator($validator);

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }
}
