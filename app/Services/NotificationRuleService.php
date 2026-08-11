<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NotificationRuleService
{
    /** @var array<string, object|null> */
    private array $ruleCache = [];

    /** @var Collection<int, object>|null */
    private ?Collection $allRulesMemo = null;

    public function isEnabled(string $eventKey, string $channel): bool
    {
        $rule = $this->findRule($eventKey, $channel);
        if ($rule === null) {
            return (bool) (config("notification.events.{$eventKey}.default.{$channel}.enabled") ?? false);
        }

        return (bool) $rule->enabled;
    }

    public function findRule(string $eventKey, string $channel): ?object
    {
        $cacheKey = $eventKey.'|'.$channel;
        if (array_key_exists($cacheKey, $this->ruleCache)) {
            return $this->ruleCache[$cacheKey];
        }

        foreach ($this->all() as $rule) {
            $this->ruleCache[$rule->event_key.'|'.$rule->channel] = $rule;
        }
        if (! array_key_exists($cacheKey, $this->ruleCache)) {
            $this->ruleCache[$cacheKey] = null;
        }

        return $this->ruleCache[$cacheKey];
    }

    /**
     * @return Collection<int, object>
     */
    public function all(): Collection
    {
        if ($this->allRulesMemo !== null) {
            return $this->allRulesMemo;
        }

        $this->allRulesMemo = collect(
            DB::table('tb_notification_rules')->orderBy('event_key')->orderBy('channel')->get()
        );

        return $this->allRulesMemo;
    }

    /**
     * @return array<string, array<string, object>>
     */
    public function matrix(): array
    {
        $matrix = [];
        foreach ($this->all() as $rule) {
            $matrix[$rule->event_key][$rule->channel] = $rule;
        }

        return $matrix;
    }

    public function seedDefaults(bool $onlyMissing = true): int
    {
        $events = config('notification.events', []);
        $inserted = 0;
        $now = now();

        foreach ($events as $eventKey => $event) {
            $channels = $event['channels'] ?? [];
            foreach ($channels as $channel) {
                $exists = DB::table('tb_notification_rules')
                    ->where('event_key', $eventKey)
                    ->where('channel', $channel)
                    ->exists();

                if ($exists && $onlyMissing) {
                    continue;
                }

                $default = $event['default'][$channel] ?? [
                    'enabled' => false,
                    'recipient_mode' => 'none',
                    'recipient_payload' => null,
                ];

                $payload = [
                    'enabled' => (bool) ($default['enabled'] ?? false),
                    'recipient_mode' => (string) ($default['recipient_mode'] ?? 'none'),
                    'recipient_payload' => isset($default['recipient_payload'])
                        ? json_encode($default['recipient_payload'], JSON_UNESCAPED_UNICODE)
                        : null,
                    'updated_at' => $now,
                ];

                if ($exists) {
                    DB::table('tb_notification_rules')
                        ->where('event_key', $eventKey)
                        ->where('channel', $channel)
                        ->update($payload);
                } else {
                    DB::table('tb_notification_rules')->insert(array_merge($payload, [
                        'event_key' => $eventKey,
                        'channel' => $channel,
                        'created_at' => $now,
                    ]));
                    $inserted++;
                }
            }
        }

        $this->forgetMemo();

        return $inserted;
    }

    /**
     * @param  array{enabled?: bool, recipient_mode?: string, recipient_payload?: array|null}  $data
     */
    public function upsert(string $eventKey, string $channel, array $data): void
    {
        $now = now();
        $row = [
            'enabled' => (bool) ($data['enabled'] ?? false),
            'recipient_mode' => (string) ($data['recipient_mode'] ?? 'none'),
            'recipient_payload' => isset($data['recipient_payload']) && $data['recipient_payload'] !== null
                ? json_encode($data['recipient_payload'], JSON_UNESCAPED_UNICODE)
                : null,
            'updated_at' => $now,
        ];

        $exists = DB::table('tb_notification_rules')
            ->where('event_key', $eventKey)
            ->where('channel', $channel)
            ->exists();

        if ($exists) {
            DB::table('tb_notification_rules')
                ->where('event_key', $eventKey)
                ->where('channel', $channel)
                ->update($row);
        } else {
            DB::table('tb_notification_rules')->insert(array_merge($row, [
                'event_key' => $eventKey,
                'channel' => $channel,
                'created_at' => $now,
            ]));
        }

        $this->forgetMemo();
    }

    /**
     * @param  array<string, array<string, array{enabled?: bool, recipient_mode?: string, role_ids?: array, user_ids?: array, permissions?: array, emails?: array}>>  $rules
     */
    public function syncFromRequest(array $rules): void
    {
        foreach ($rules as $eventKey => $channels) {
            if (! is_array($channels)) {
                continue;
            }
            foreach ($channels as $channel => $row) {
                if (! is_array($row) || ! in_array($channel, ['web', 'email'], true)) {
                    continue;
                }
                if (! array_key_exists($eventKey, config('notification.events', []))) {
                    continue;
                }

                $mode = (string) ($row['recipient_mode'] ?? 'none');
                if (! empty($row['emails_text']) && is_string($row['emails_text'])) {
                    $row['emails'] = preg_split('/[\s,;]+/', $row['emails_text'], -1, PREG_SPLIT_NO_EMPTY);
                }
                $payload = $this->buildPayload($mode, $row);

                $this->upsert($eventKey, $channel, [
                    'enabled' => (bool) ($row['enabled'] ?? false),
                    'recipient_mode' => $mode,
                    'recipient_payload' => $payload,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    private function buildPayload(string $mode, array $row): ?array
    {
        return match ($mode) {
            'roles' => ['role_ids' => array_values(array_map('intval', $row['role_ids'] ?? []))],
            'users' => ['user_ids' => array_values(array_map('intval', $row['user_ids'] ?? []))],
            'permission' => ['permissions' => array_values(array_filter($row['permissions'] ?? [], 'is_string'))],
            'external_emails' => ['emails' => array_values(array_filter($row['emails'] ?? [], fn ($e) => is_string($e) && $e !== ''))],
            default => null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function decodePayload(?object $rule): array
    {
        if ($rule === null || empty($rule->recipient_payload)) {
            return [];
        }

        $decoded = json_decode((string) $rule->recipient_payload, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function applyPreset(string $preset): void
    {
        $events = config('notification.events', []);

        foreach ($events as $eventKey => $event) {
            foreach ($event['channels'] ?? [] as $channel) {
                $enabled = match ($preset) {
                    'production' => $this->productionPresetEnabled($eventKey, $channel),
                    'quiet' => $this->quietPresetEnabled($eventKey, $channel),
                    default => (bool) ($event['default'][$channel]['enabled'] ?? false),
                };

                $default = $event['default'][$channel] ?? [
                    'recipient_mode' => 'none',
                    'recipient_payload' => null,
                ];

                $this->upsert($eventKey, $channel, [
                    'enabled' => $enabled,
                    'recipient_mode' => (string) ($default['recipient_mode'] ?? 'none'),
                    'recipient_payload' => $default['recipient_payload'] ?? null,
                ]);
            }
        }
    }

    private function forgetMemo(): void
    {
        $this->allRulesMemo = null;
        $this->ruleCache = [];
    }

    private function productionPresetEnabled(string $eventKey, string $channel): bool
    {
        if ($channel === 'web') {
            return in_array($eventKey, [
                'transaction_created',
                'transaction_checkin',
                'transaction_completed',
                'feedback_ticket_created',
                'feedback_ticket_status',
                'feedback_ticket_reply',
                'mobile_device_registration_request',
            ], true);
        }

        return in_array($eventKey, ['backup_failed', 'line_push_failed'], true);
    }

    private function quietPresetEnabled(string $eventKey, string $channel): bool
    {
        if ($channel === 'email') {
            return $eventKey === 'backup_failed';
        }

        return in_array($eventKey, ['feedback_ticket_created', 'feedback_ticket_status'], true);
    }
}
