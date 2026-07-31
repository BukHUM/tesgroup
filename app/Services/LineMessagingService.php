<?php

namespace App\Services;

use App\Models\LineMessageLog;
use App\Models\LinePendingLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LineMessagingService
{
    public function __construct(
        private readonly ChannelSettingsService $channelSettings,
    ) {}

    public function isConfigured(): bool
    {
        if (! $this->channelSettings->getBool('line', 'enabled', true)) {
            return false;
        }

        return $this->channelSettings->isLineConfigured();
    }

    private function accessToken(): ?string
    {
        return $this->channelSettings->getString('line', 'channel_access_token');
    }

    private function channelSecret(): ?string
    {
        return $this->channelSettings->getString('line', 'channel_secret');
    }

    /**
     * @return array{ok: bool, skipped?: bool, reason?: string, request_id?: string, error?: string, fallback?: bool}
     */
    public function pushText(
        string $lineUserId,
        string $message,
        ?int $hospitalId = null,
        ?int $transactionId = null,
        string $messageType = 'generic',
    ): array {
        return $this->pushMessages(
            $lineUserId,
            [['type' => 'text', 'text' => $message]],
            $hospitalId,
            $transactionId,
            $messageType,
            $message,
        );
    }

    /**
     * ส่ง Flex Message — ถ้าไม่สำเร็จจะ fallback เป็นข้อความ altText ครั้งเดียว
     *
     * @param  array<string, mixed>  $contents  Flex bubble/carousel contents
     * @return array{ok: bool, skipped?: bool, reason?: string, request_id?: string, error?: string, fallback?: bool}
     */
    public function pushFlex(
        string $lineUserId,
        array $contents,
        string $altText,
        ?int $hospitalId = null,
        ?int $transactionId = null,
        string $messageType = 'generic',
    ): array {
        $altText = mb_substr(trim($altText), 0, 400);
        if ($altText === '') {
            $altText = 'การแจ้งเตือนจาก TES';
        }

        $result = $this->pushMessages(
            $lineUserId,
            [[
                'type' => 'flex',
                'altText' => $altText,
                'contents' => $contents,
            ]],
            $hospitalId,
            $transactionId,
            $messageType,
            $altText,
            notifyOnFailure: false,
        );

        if ($result['ok'] ?? false) {
            return $result;
        }

        if ($result['skipped'] ?? false) {
            return $result;
        }

        $fallback = $this->pushText(
            $lineUserId,
            $altText,
            $hospitalId,
            $transactionId,
            $messageType,
        );

        if ($fallback['ok'] ?? false) {
            $fallback['fallback'] = true;

            return $fallback;
        }

        return array_merge($fallback, [
            'error' => $result['error'] ?? $fallback['error'] ?? 'flex_and_text_failed',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @return array{ok: bool, skipped?: bool, reason?: string, request_id?: string, error?: string}
     */
    private function pushMessages(
        string $lineUserId,
        array $messages,
        ?int $hospitalId,
        ?int $transactionId,
        string $messageType,
        string $textPreview,
        bool $notifyOnFailure = true,
    ): array {
        if (! $this->isConfigured()) {
            $this->logMessage($hospitalId, $transactionId, $messageType, $lineUserId, 'skipped', null, 'LINE not configured');

            return ['ok' => false, 'skipped' => true, 'reason' => 'not_configured'];
        }

        $url = config('line.api_base').'/message/push';
        $body = [
            'to' => $lineUserId,
            'messages' => $messages,
        ];

        try {
            $response = Http::withToken($this->accessToken())
                ->connectTimeout(5)
                ->timeout(15)
                ->post($url, $body);

            if ($response->successful()) {
                $this->logMessage($hospitalId, $transactionId, $messageType, $lineUserId, 'sent', null, null, $textPreview, $messages);

                return ['ok' => true];
            }

            $error = 'HTTP '.$response->status().': '.$response->body();
            $this->logMessage($hospitalId, $transactionId, $messageType, $lineUserId, 'failed', null, $error, $textPreview, $messages);
            Log::warning('LINE push failed', ['user' => $lineUserId, 'status' => $response->status()]);
            if ($notifyOnFailure) {
                $this->notifyLinePushFailed($lineUserId, $messageType, $error);
            }

            return ['ok' => false, 'error' => $error];
        } catch (\Throwable $e) {
            $this->logMessage($hospitalId, $transactionId, $messageType, $lineUserId, 'failed', null, $e->getMessage(), $textPreview, $messages);
            Log::error('LINE push exception', ['message' => $e->getMessage()]);
            if ($notifyOnFailure) {
                $this->notifyLinePushFailed($lineUserId, $messageType, $e->getMessage());
            }

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * ดึงชื่อที่ผู้ใช้เห็นใน LINE + รูปโปรไฟล์ (ต้อง Add Friend OA แล้ว)
     *
     * @return array{displayName: string, pictureUrl: ?string, userId: string}|null
     */
    public function getUserProfile(string $lineUserId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::withToken($this->accessToken())
                ->connectTimeout(5)
                ->timeout(10)
                ->get(config('line.api_base').'/profile/'.$lineUserId);

            if (! $response->successful()) {
                Log::debug('LINE profile fetch failed', [
                    'userId' => $lineUserId,
                    'status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();
            if (! is_array($data) || empty($data['displayName'])) {
                return null;
            }

            return [
                'displayName' => (string) $data['displayName'],
                'pictureUrl' => isset($data['pictureUrl']) ? (string) $data['pictureUrl'] : null,
                'userId' => (string) ($data['userId'] ?? $lineUserId),
            ];
        } catch (\Throwable $e) {
            Log::debug('LINE profile exception', ['userId' => $lineUserId, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** อัปเดตชื่อ/รูปจาก LINE API ถ้ายังไม่มี (ใช้ตอนโหลดหน้าแก้ไข รพ.) */
    public function enrichPendingLinksWithoutProfile(Collection $links, int $maxFetch = 15): void
    {
        $fetched = 0;
        foreach ($links as $pending) {
            if (! $pending instanceof LinePendingLink) {
                continue;
            }
            if (filled($pending->display_name) || $fetched >= $maxFetch) {
                continue;
            }
            if ($this->applyProfileToPending($pending)) {
                $fetched++;
            }
        }
    }

    public function applyProfileToPending(LinePendingLink $pending): bool
    {
        $profile = $this->getUserProfile($pending->line_user_id);
        if ($profile === null) {
            return false;
        }

        $pending->update([
            'display_name' => $profile['displayName'],
            'line_picture_url' => $profile['pictureUrl'],
        ]);

        return true;
    }

    /**
     * เติมชื่อ/รูปจาก LINE Profile API เมื่อยังไม่มี (เช่น มีชื่อจากฟอร์มแต่ไม่มีรูป)
     *
     * @return array{displayName: ?string, pictureUrl: ?string}
     */
    public function resolveProfileFields(
        string $lineUserId,
        ?string $displayName = null,
        ?string $pictureUrl = null,
    ): array {
        $needsProfile = blank($pictureUrl) || blank($displayName);

        if ($needsProfile) {
            $profile = $this->getUserProfile($lineUserId);
            if ($profile !== null) {
                if (blank($displayName)) {
                    $displayName = $profile['displayName'];
                }
                if (blank($pictureUrl)) {
                    $pictureUrl = $profile['pictureUrl'];
                }
            }
        }

        return [
            'displayName' => $displayName,
            'pictureUrl' => $pictureUrl,
        ];
    }

    public function verifyWebhookSignature(string $body, ?string $signature): bool
    {
        $secret = $this->channelSecret();
        if (! is_string($secret) || $secret === '' || $signature === null || $signature === '') {
            return false;
        }

        $hash = base64_encode(hash_hmac('sha256', $body, $secret, true));

        return hash_equals($hash, $signature);
    }

    private function notifyLinePushFailed(?string $lineUserId, string $messageType, string $error): void
    {
        try {
            app(NotificationDispatcherService::class)->dispatch(
                'line_push_failed',
                'ส่ง LINE ไม่สำเร็จ',
                'ประเภท: '.$messageType.' — '.mb_substr($error, 0, 300),
                ['line_user_id' => $lineUserId, 'message_type' => $messageType],
            );
        } catch (\Throwable) {
            // ไม่ให้กระทบ flow หลัก
        }
    }

    /**
     * @param  list<array<string, mixed>>|null  $messages
     */
    private function logMessage(
        ?int $hospitalId,
        ?int $transactionId,
        string $messageType,
        ?string $lineUserId,
        string $status,
        ?string $requestId,
        ?string $errorMessage,
        ?string $textPreview = null,
        ?array $messages = null,
    ): void {
        $snapshot = null;
        if ($textPreview !== null || $messages !== null) {
            $snapshot = [
                'text' => $textPreview !== null ? mb_substr($textPreview, 0, 500) : null,
            ];
            if ($messages !== null && isset($messages[0]['type'])) {
                $snapshot['type'] = $messages[0]['type'];
            }
        }

        LineMessageLog::create([
            'hospital_id' => $hospitalId,
            'transaction_id' => $transactionId,
            'message_type' => $messageType,
            'line_user_id' => $lineUserId,
            'status' => $status,
            'line_request_id' => $requestId,
            'error_message' => $errorMessage,
            'payload_snapshot' => $snapshot,
            'sent_at' => now(),
        ]);
    }
}
