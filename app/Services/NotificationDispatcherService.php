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
            fn (int $id) => ! in_array($id, $exclude, true)
                && $this->userPreferences->allows($id, $eventKey, 'web')
        ));

        if ($userIds === []) {
            return;
        }

        foreach ($userIds as $userId) {
            NotificationController::createNotification($eventKey, $title, $message, $userId, $data);
        }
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
        if (! $this->rules->isEnabled($ruleKey, 'email')) {
            return;
        }

        if (! $this->emailChannel->canSend()) {
            return;
        }

        $emails = $this->resolver->resolveEmails($ruleKey, $context);
        if ($emails === []) {
            return;
        }

        $subject = $context['email_subject'] ?? $title;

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
