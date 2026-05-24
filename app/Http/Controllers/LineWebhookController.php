<?php

namespace App\Http\Controllers;

use App\Models\LinePendingLink;
use App\Services\ChannelSettingsService;
use App\Services\LineMessagingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LineWebhookController extends Controller
{
    public function __construct(
        private readonly LineMessagingService $lineMessaging,
        private readonly ChannelSettingsService $channelSettings,
    ) {}

    public function handle(Request $request)
    {
        if (! $this->channelSettings->getBool('line', 'webhook_enabled', true)) {
            return response('OK', 200);
        }

        $body = $request->getContent();
        $signature = $request->header('X-Line-Signature');

        $skipVerify = config('app.debug') && $this->channelSettings->getBool('line', 'webhook_skip_signature_verify', false);

        if (! $skipVerify && ! $this->lineMessaging->verifyWebhookSignature($body, $signature)) {
            Log::warning('LINE webhook: invalid signature (ตรวจ LINE_CHANNEL_SECRET ใน .env ให้ตรงกับ Channel secret ใน LINE Console)');

            return response('Invalid signature', 400);
        }

        $payload = json_decode($body, true);
        if (! is_array($payload)) {
            return response('OK', 200);
        }

        $events = $payload['events'] ?? [];
        Log::info('LINE webhook received', ['event_count' => count($events)]);

        foreach ($events as $event) {
            try {
                $this->processEvent($event);
            } catch (\Throwable $e) {
                Log::error('LINE webhook processEvent failed', [
                    'type' => $event['type'] ?? null,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return response('OK', 200);
    }

    private function processEvent(array $event): void
    {
        $type = $event['type'] ?? '';
        $source = $event['source'] ?? [];
        $userId = $source['userId'] ?? null;

        if (! is_string($userId) || $userId === '') {
            return;
        }

        $now = now();
        $pending = LinePendingLink::query()->where('line_user_id', $userId)->first();

        if ($pending) {
            $pending->update([
                'last_event_type' => $type,
                'last_seen_at' => $now,
            ]);
        } else {
            $pending = LinePendingLink::create([
                'line_user_id' => $userId,
                'display_name' => null,
                'last_event_type' => $type,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
            Log::info('LINE pending link created', ['userId' => $userId, 'type' => $type]);
        }

        $this->lineMessaging->applyProfileToPending($pending);

        if ($type === 'follow') {
            Log::info('LINE follow', ['userId' => $userId]);
        }
    }
}
