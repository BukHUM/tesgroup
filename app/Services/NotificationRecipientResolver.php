<?php

namespace App\Services;

use App\Models\User;
use App\Support\FeedbackManagerUserIds;
use Illuminate\Support\Facades\DB;

class NotificationRecipientResolver
{
    /** @var array<string, array<int, int>> */
    private array $permissionUserCache = [];

    public function __construct(
        private readonly NotificationRuleService $rules,
        private readonly UserNotificationPreferenceService $userPreferences,
    ) {}

    /**
     * @param  array{reporter_id?: int, explicit_user_ids?: array<int, int>}  $context
     * @return array<int, int>
     */
    public function resolveUserIds(string $eventKey, string $channel, array $context = []): array
    {
        if (! empty($context['explicit_user_ids'])) {
            return $this->uniqueIntIds($context['explicit_user_ids']);
        }

        $rule = $this->rules->findRule($eventKey, $channel);
        $mode = $rule?->recipient_mode ?? $this->defaultMode($eventKey, $channel);
        $payload = $this->decodePayload($rule?->recipient_payload);

        return match ($mode) {
            'reporter' => isset($context['reporter_id']) ? [(int) $context['reporter_id']] : [],
            'feedback_managers' => $this->feedbackManagerIds($context['exclude_user_ids'] ?? []),
            'roles' => $this->usersByRoleIds($payload['role_ids'] ?? []),
            'users' => $this->uniqueIntIds($payload['user_ids'] ?? []),
            'permission' => $this->usersByPermissions($payload['permissions'] ?? []),
            'none' => $this->resolveNoneMode($eventKey, $channel),
            default => [],
        };
    }

    /**
     * @param  array{reporter_id?: int, explicit_user_ids?: array<int, int>, preference_event_key?: string}  $context
     * @return array<int, string>
     */
    public function resolveEmails(string $eventKey, array $context = []): array
    {
        $rule = $this->rules->findRule($eventKey, 'email');
        $mode = $rule?->recipient_mode ?? $this->defaultMode($eventKey, 'email');
        $payload = $this->decodePayload($rule?->recipient_payload);
        $preferenceEventKey = (string) ($context['preference_event_key'] ?? $eventKey);

        $emails = [];

        if ($mode === 'external_emails') {
            foreach ($payload['emails'] ?? [] as $email) {
                if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emails[] = strtolower($email);
                }
            }
        } else {
            $userIds = $this->resolveUserIds($eventKey, 'email', $context);
            if ($userIds !== []) {
                $emails = User::query()
                    ->whereIn('id', $userIds)
                    ->where('inactive', 0)
                    ->whereNotNull('email')
                    ->where('email', '!=', '')
                    ->get(['id', 'email'])
                    ->filter(fn (User $user) => $this->userPreferences->allows((int) $user->id, $preferenceEventKey, 'email'))
                    ->pluck('email')
                    ->map(fn ($e) => strtolower((string) $e))
                    ->all();
            }
        }

        return array_values(array_unique(array_filter($emails)));
    }

    /**
     * @param  array<int, int>  $exclude
     * @return array<int, int>
     */
    private function feedbackManagerIds(array $exclude = []): array
    {
        return array_values(array_filter(
            FeedbackManagerUserIds::resolve(null),
            fn (int $id) => ! in_array($id, $exclude, true)
        ));
    }

    /**
     * @param  array<int, mixed>  $roleIds
     * @return array<int, int>
     */
    private function usersByRoleIds(array $roleIds): array
    {
        $roleIds = $this->uniqueIntIds($roleIds);
        if ($roleIds === []) {
            return [];
        }

        return DB::table('tb_user_roles')
            ->join('tb_user', 'tb_user.id', '=', 'tb_user_roles.user_id')
            ->whereIn('tb_user_roles.role_id', $roleIds)
            ->where('tb_user.inactive', 0)
            ->distinct()
            ->pluck('tb_user.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<int, int>
     */
    private function usersByPermissions(array $permissions): array
    {
        $permissions = array_values(array_filter($permissions, fn ($perm) => is_string($perm) && $perm !== ''));
        if ($permissions === []) {
            return [];
        }

        sort($permissions);
        $cacheKey = implode('|', $permissions);
        if (array_key_exists($cacheKey, $this->permissionUserCache)) {
            return $this->permissionUserCache[$cacheKey];
        }

        $userIds = User::query()
            ->where('inactive', 0)
            ->with(['roles' => fn ($query) => $query->where('inactive', 0)])
            ->get()
            ->filter(function (User $user) use ($permissions) {
                foreach ($permissions as $perm) {
                    if ($user->hasWebPermission($perm)) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $this->permissionUserCache[$cacheKey] = $userIds;

        return $userIds;
    }

  /**
     * @return array<int, int>
     */
    private function resolveNoneMode(string $eventKey, string $channel): array
    {
        if ($channel !== 'web') {
            return [];
        }

        $group = config("notification.events.{$eventKey}.group");

        return match ($group) {
            'transactions' => $this->usersByPermissions(['transactions']),
            'feedback' => [],
            'system' => $this->usersByPermissions(['settings']),
            default => [],
        };
    }

    private function defaultMode(string $eventKey, string $channel): string
    {
        return (string) (config("notification.events.{$eventKey}.default.{$channel}.recipient_mode") ?? 'none');
    }

    /**
     * @return array<string, mixed>
     */
    private function decodePayload(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function uniqueIntIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));
    }
}
