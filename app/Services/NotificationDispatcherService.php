<?php

namespace App\Services;

use App\Http\Controllers\NotificationController;
use App\Mail\SystemNotificationMail;
use Illuminate\Support\Facades\Log;

class NotificationDispatcherService
{
    /** @var array<string, string> */
    private const EVENT_ALIASES = [
        'feedback_ticket_reply_staff' => 'feedback_ticket_reply',
        'feedback_ticket_reply_reporter' => 'feedback_ticket_reply',
        'feedback_ticket_assigned' => 'feedback_ticket_status',
    ];

    public function __construct(
        private readonly NotificationRuleService $rules,
        private readonly NotificationRecipientResolver $resolver,
        private readonly EmailNotificationChannel $emailChannel,
        private readonly AppSettingService $appSettings,
        private readonly UserNotificationPreferenceService $userPreferences,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array{explicit_user_ids?: array<int, int>, exclude_user_ids?: array<int, int>, reporter_id?: int, email_subject?: string}  $context
     */
    public function dispatch(
        string $eventKey,
        string $title,
        string $message,
        array $data = [],
        array $context = [],
    ): void {
        if (! $this->isDispatcherEnabled()) {
            $this->dispatchLegacy($eventKey, $title, $message, $data, $context);

            return;
        }

        $ruleKey = $this->resolveRuleKey($eventKey);

        try {
            $this->dispatchWeb($ruleKey, $eventKey, $title, $message, $data, $context);
            $this->dispatchEmail($ruleKey, $eventKey, $title, $message, $data, $context);
        } catch (\Throwable $e) {
            Log::warning('NotificationDispatcher failed', [
                'event' => $eventKey,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function isDispatcherEnabled(): bool
    {
        $value = $this->appSettings->get('notifications_dispatcher_enabled', '1');

        return ! in_array((string) $value, ['0', 'false', 'off'], true);
    }

    private function resolveRuleKey(string $eventKey): string
    {
        if ($this->rules->findRule($eventKey, 'web') || $this->rules->findRule($eventKey, 'email')) {
            return $eventKey;
        }

        return self::EVENT_ALIASES[$eventKey] ?? $eventKey;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{explicit_user_ids?: array<int, int>, exclude_user_ids?: array<int, int>, reporter_id?: int}  $context
     */
    private function dispatchWeb(
        string $ruleKey,
        string $eventKey,
        string $title,
        string $message,
        array $data,
        array $context,
    ): void {
        if (! $this->rules->isEnabled($ruleKey, 'web')) {
            return;
        }

        $exclude = $context['exclude_user_ids'] ?? [];
        $userIds = $this->resolver->resolveUserIds($ruleKey, 'web', $context);
        $userIds = array_values(array_filter(
            $userIds,
            fn (int $id) => ! in_array($id, $exclude, true),
        ));
        $userIds = $this->userPreferences->filterAllowedUserIds($userIds, $eventKey, 'web');

        if ($userIds === []) {
            return;
        }

        NotificationController::createNotificationsForUsers(
            $eventKey,
            $title,
            $message,
            $userIds,
            $data,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{explicit_user_ids?: array<int, int>, exclude_user_ids?: array<int, int>, reporter_id?: int, email_subject?: string}  $context
     */
    private function dispatchEmail(
        string $ruleKey,
        string $eventKey,
        string $title,
        string $message,
        array $data,
        array $context,
    ): void {
        $subject = $context['email_subject'] ?? $title;

        if (! $this->rules->isEnabled($ruleKey, 'email')) {
            return;
        }

        if (! $this->emailChannel->canSend()) {
            $this->emailChannel->logSkipped($eventKey, 'email_channel_disabled_or_not_configured', $subject, $data);

            return;
        }

        $send = function () use ($ruleKey, $eventKey, $subject, $message, $data, $context) {
            $this->sendEmailNotifications($ruleKey, $eventKey, $subject, $message, $data, $context);
        };

        if ($this->shouldSendEmailSynchronously()) {
            $send();

            return;
        }

        defer($send);
    }

    /**
     * เมื่ออยู่ใน defer callback ของ request แล้ว ต้องส่งอีเมลทันที
     * (defer ซ้อน defer จะไม่ถูก invoke ใน terminate เดียวกัน)
     */
    private function shouldSendEmailSynchronously(): bool
    {
        return app()->bound('notifications.after_response')
            && app('notifications.after_response') === true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{explicit_user_ids?: array<int, int>, exclude_user_ids?: array<int, int>, reporter_id?: int, email_subject?: string}  $context
     */
    private function sendEmailNotifications(
        string $ruleKey,
        string $eventKey,
        string $subject,
        string $message,
        array $data,
        array $context,
    ): void {
        $emailContext = array_merge($context, ['preference_event_key' => $eventKey]);
        $emails = $this->resolver->resolveEmails($ruleKey, $emailContext);
        if ($emails === []) {
            $this->emailChannel->logSkipped(
                $eventKey,
                $this->describeSkippedEmail($ruleKey, $emailContext),
                $subject,
                $data,
            );

            return;
        }

        foreach ($emails as $email) {
            try {
                $this->emailChannel->sendEvent($email, $subject, $message, $eventKey, $data);
            } catch (\Throwable $e) {
                Log::warning('Notification email send failed', [
                    'event' => $eventKey,
                    'email' => $email,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * @param  array{explicit_user_ids?: array<int, int>, reporter_id?: int, preference_event_key?: string}  $context
     */
    private function describeSkippedEmail(string $ruleKey, array $context): string
    {
        $prefKey = (string) ($context['preference_event_key'] ?? $ruleKey);
        $userIds = $this->resolver->resolveUserIds($ruleKey, 'email', $context);

        if ($userIds === []) {
            return 'no_recipients: ไม่พบผู้รับตามกฎ (โหมดผู้รับหรือบริบทไม่ตรง)';
        }

        $users = \App\Models\User::query()
            ->whereIn('id', $userIds)
            ->where('inactive', 0)
            ->get(['id', 'email']);

        $noEmail = $users->filter(fn (\App\Models\User $u) => trim((string) $u->email) === '')->count();
        $optedOut = $users->filter(function (\App\Models\User $u) use ($prefKey) {
            return trim((string) $u->email) !== ''
                && ! $this->userPreferences->allows((int) $u->id, $prefKey, 'email');
        })->count();

        $parts = [];
        if ($noEmail > 0) {
            $parts[] = "ผู้ใช้ {$noEmail} คนไม่มีอีเมลในระบบ";
        }
        if ($optedOut > 0) {
            $parts[] = "ผู้ใช้ {$optedOut} คนปิดรับอีเมลเหตุการณ์นี้";
        }

        return $parts !== []
            ? 'no_deliverable_email: '.implode('; ', $parts)
            : 'no_deliverable_email: ไม่พบอีเมลที่ส่งได้';
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{explicit_user_ids?: array<int, int>}  $context
     */
    private function dispatchLegacy(
        string $eventKey,
        string $title,
        string $message,
        array $data,
        array $context,
    ): void {
        if (! empty($context['explicit_user_ids'])) {
            foreach ($context['explicit_user_ids'] as $userId) {
                NotificationController::createNotification($eventKey, $title, $message, (int) $userId, $data);
            }

            return;
        }

        NotificationController::createGlobalNotification($eventKey, $title, $message, $data);
    }
}
