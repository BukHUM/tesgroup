<?php

namespace App\Support;

use App\Jobs\SendFeedbackReplyNotificationsJob;
use App\Jobs\SendFeedbackStoreNotificationsJob;
use App\Services\FeedbackNotificationService;
use Illuminate\Support\Facades\Log;

/**
 * คิวแจ้งเตือน feedback ให้รันหลังส่ง HTTP response แล้ว (middleware terminate)
 */
final class FeedbackPendingNotifications
{
    /** @var list<array{ticket_id: int, actor_id: int}> */
    private static array $storeJobs = [];

    /** @var list<SendFeedbackReplyNotificationsJob> */
    private static array $replyJobs = [];

    public static function queueStore(int $ticketId, int $actorId): void
    {
        self::$storeJobs[] = [
            'ticket_id' => $ticketId,
            'actor_id' => $actorId,
        ];
    }

    public static function queueReply(SendFeedbackReplyNotificationsJob $job): void
    {
        self::$replyJobs[] = $job;
    }

    public static function hasPending(): bool
    {
        return self::$storeJobs !== [] || self::$replyJobs !== [];
    }

    public static function flush(): void
    {
        if (! self::hasPending()) {
            return;
        }

        app()->instance('notifications.after_response', true);

        try {
            $notificationService = app(FeedbackNotificationService::class);

            foreach (self::$storeJobs as $payload) {
                try {
                    (new SendFeedbackStoreNotificationsJob(
                        $payload['ticket_id'],
                        $payload['actor_id'],
                    ))->handle($notificationService);

                    Log::info('Feedback store notifications dispatched (after response)', [
                        'ticket_id' => $payload['ticket_id'],
                        'actor_id' => $payload['actor_id'],
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Feedback store notifications failed (after response)', [
                        'ticket_id' => $payload['ticket_id'],
                        'actor_id' => $payload['actor_id'],
                        'message' => $e->getMessage(),
                    ]);
                }
            }

            foreach (self::$replyJobs as $job) {
                try {
                    $job->handle($notificationService);
                    Log::info('Feedback reply notifications dispatched (after response)', [
                        'ticket_id' => $job->ticketId,
                        'user_id' => $job->userId,
                    ]);
                } catch (\Throwable $e) {
                    Log::error('Feedback reply notifications failed (after response)', [
                        'ticket_id' => $job->ticketId,
                        'user_id' => $job->userId,
                        'message' => $e->getMessage(),
                    ]);
                }
            }
        } finally {
            self::$storeJobs = [];
            self::$replyJobs = [];
            app()->forgetInstance('notifications.after_response');
        }
    }

    /** สำหรับ tests / artisan ที่ไม่วิ่ง terminate middleware */
    public static function flushIfNeeded(): void
    {
        if (self::hasPending()) {
            self::flush();
        }
    }
}
