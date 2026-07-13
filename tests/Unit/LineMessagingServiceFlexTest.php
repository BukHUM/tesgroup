<?php

namespace Tests\Unit;

use App\Services\ChannelSettingsService;
use App\Services\LineMessagingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LineMessagingServiceFlexTest extends TestCase
{
    private LineMessagingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_line_message_log');
        Schema::create('tb_line_message_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('message_type', 64)->nullable();
            $table->string('line_user_id', 64)->nullable();
            $table->string('status', 32)->nullable();
            $table->string('line_request_id')->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload_snapshot')->nullable();
            $table->timestamp('sent_at')->nullable();
        });

        $channel = Mockery::mock(ChannelSettingsService::class);
        $channel->shouldReceive('getBool')->with('line', 'enabled', true)->andReturn(true);
        $channel->shouldReceive('isLineConfigured')->andReturn(true);
        $channel->shouldReceive('getString')->with('line', 'channel_access_token')->andReturn('test-token');
        $channel->shouldReceive('getString')->with('line', 'channel_secret')->andReturn('test-secret');

        $this->service = new LineMessagingService($channel);
        config(['line.api_base' => 'https://api.line.me/v2/bot']);
    }

    #[Test]
    public function push_flex_sends_flex_message_body(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::response([], 200),
        ]);

        $contents = [
            'type' => 'bubble',
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'contents' => [
                    ['type' => 'text', 'text' => 'hello'],
                ],
            ],
        ];

        $result = $this->service->pushFlex(
            'U123',
            $contents,
            'สรุปสั้น',
            1,
            2,
            'departure',
        );

        $this->assertTrue($result['ok']);
        Http::assertSent(function ($request) use ($contents) {
            $body = $request->data();

            return ($body['to'] ?? null) === 'U123'
                && ($body['messages'][0]['type'] ?? null) === 'flex'
                && ($body['messages'][0]['altText'] ?? null) === 'สรุปสั้น'
                && ($body['messages'][0]['contents'] ?? null) === $contents;
        });
    }

    #[Test]
    public function push_flex_falls_back_to_text_when_flex_fails(): void
    {
        Http::fake([
            'https://api.line.me/v2/bot/message/push' => Http::sequence()
                ->push(['message' => 'flex bad'], 400)
                ->push([], 200),
        ]);

        $result = $this->service->pushFlex(
            'U999',
            ['type' => 'bubble', 'body' => ['type' => 'box', 'layout' => 'vertical', 'contents' => []]],
            'ข้อความสำรอง',
            null,
            null,
            'test',
        );

        $this->assertTrue($result['ok']);
        $this->assertTrue($result['fallback'] ?? false);

        Http::assertSentCount(2);
        $requests = Http::recorded();
        $this->assertSame('flex', $requests[0][0]->data()['messages'][0]['type']);
        $this->assertSame('text', $requests[1][0]->data()['messages'][0]['type']);
        $this->assertSame('ข้อความสำรอง', $requests[1][0]->data()['messages'][0]['text']);
    }
}
