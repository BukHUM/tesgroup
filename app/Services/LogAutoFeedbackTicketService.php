<?php

namespace App\Services;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Support\FeedbackManagerUserIds;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LogAutoFeedbackTicketService
{
    /** @var array<string, int> */
    private const LEVEL_RANK = [
        'debug' => 0,
        'info' => 1,
        'notice' => 2,
        'warning' => 3,
        'error' => 4,
        'critical' => 5,
        'alert' => 6,
        'emergency' => 7,
    ];

    public function __construct(
        private readonly ApplicationLogAlertReader $logReader,
        private readonly FeedbackTicketActivityService $activityService,
        private readonly FeedbackNotificationService $notificationService,
        private readonly AppSettingService $appSettings,
        private readonly LogAlertFingerprintNormalizer $fingerprintNormalizer,
    ) {}

    public function isEnabled(): bool
    {
        $fromDb = $this->appSettings->get('log_auto_feedback_enabled');
        if ($fromDb !== null) {
            return in_array((string) $fromDb, ['1', 'true', 'yes'], true);
        }

        return (bool) config('feedback.log_auto_ticket.enabled', false);
    }

    public function dedupeHours(): int
    {
        $hours = $this->appSettings->getInt('log_auto_feedback_dedupe_hours', 0);

        return $hours > 0
            ? $hours
            : (int) config('feedback.log_auto_ticket.dedupe_hours', 24);
    }

    public function minOccurrences(): int
    {
        $fromDb = $this->appSettings->getInt('log_auto_feedback_min_occurrences', 0);

        return $fromDb > 0
            ? $fromDb
            : max(1, (int) config('feedback.log_auto_ticket.min_occurrences', 1));
    }

    public function maxPerRun(): int
    {
        return max(1, (int) config('feedback.log_auto_ticket.max_per_run', 5));
    }

    public function minLevel(): string
    {
        return strtolower((string) config('feedback.log_auto_ticket.min_level', 'error'));
    }

    /**
     * @param  array{at?: string, level?: string, file?: string, summary?: string, content?: string|null}  $alert
     */
    public function fingerprint(array $alert): string
    {
        return $this->fingerprintNormalizer->fingerprint($this->enrichAlert($alert));
    }

    /**
     * @return array{created: int, skipped: int, recurrence: int, disabled?: bool, errors: list<string>}
     */
    public function process(): array
    {
        if (! $this->isEnabled()) {
            return ['created' => 0, 'skipped' => 0, 'recurrence' => 0, 'disabled' => true, 'errors' => []];
        }

        try {
            return $this->processAlerts();
        } catch (\Throwable $e) {
            report($e);

            return [
                'created' => 0,
                'skipped' => 0,
                'recurrence' => 0,
                'errors' => ['process: '.$e->getMessage()],
            ];
        }
    }

    /**
     * ข้าม log ที่เป็น meta-error ของ scheduler/cron (ป้องกัน feedback loop)
     *
     * @param  array{summary?: string, content?: string|null}  $alert
     */
    public function shouldSkipAlert(array $alert): bool
    {
        $haystack = strtolower(trim(
            ((string) ($alert['summary'] ?? '')).' '.((string) ($alert['content'] ?? ''))
        ));

        if ($haystack === '') {
            return false;
        }

        if (str_contains($haystack, 'logs:auto-feedback-tickets')) {
            return true;
        }

        return str_contains($haystack, 'scheduled command')
            && str_contains($haystack, 'failed with exit code');
    }

    /**
     * @return array{created: int, skipped: int, recurrence: int, errors: list<string>}
     */
    private function processAlerts(): array
    {
        $systemUser = $this->resolveSystemUser();
        if ($systemUser === null) {
            return [
                'created' => 0,
                'skipped' => 0,
                'recurrence' => 0,
                'errors' => ['ไม่พบผู้ใช้ระบบสำหรับสร้างเคส — ตั้ง FEEDBACK_LOG_AUTO_USER_ID หรือให้มีผู้ดูแล feedback'],
            ];
        }

        $scanLimit = max(10, (int) config('feedback.log_auto_ticket.scan_limit', 100));
        $alerts = $this->logReader->scanAlerts($scanLimit, $this->levelsAtOrAbove($this->minLevel()));

        $created = 0;
        $skipped = 0;
        $recurrence = 0;
        $errors = [];
        $dedupeHours = $this->dedupeHours();
        $minOccurrences = $this->minOccurrences();
        $handledFingerprints = [];

        foreach ($alerts as $alert) {
            if ($created >= $this->maxPerRun()) {
                break;
            }

            try {
                $enrichedAlert = $this->enrichAlert($alert);

                if ($this->shouldSkipAlert($enrichedAlert)) {
                    $skipped++;

                    continue;
                }

                $fingerprint = $this->fingerprintNormalizer->fingerprint($enrichedAlert);
                $signature = $this->fingerprintNormalizer->signature($enrichedAlert);

                if (isset($handledFingerprints[$fingerprint])) {
                    $skipped++;

                    continue;
                }

                $dedupeRow = DB::table('tb_log_feedback_ticket_dedupe')
                    ->where('fingerprint', $fingerprint)
                    ->first();
                $nextCount = (int) ($dedupeRow->occurrence_count ?? 0) + 1;

                $openTicket = $this->findOpenAutoLogTicket($fingerprint);
                if ($openTicket !== null) {
                    $this->recordRecurrence($openTicket, $enrichedAlert, $fingerprint, $signature, $nextCount);
                    $handledFingerprints[$fingerprint] = true;
                    $recurrence++;
                    $skipped++;

                    continue;
                }

                $hasLinkedTicket = $dedupeRow !== null && $dedupeRow->feedback_ticket_id !== null;

                if ($hasLinkedTicket && $this->isWithinDedupeWindow($dedupeRow, $dedupeHours)) {
                    $this->updateDedupeOccurrence($fingerprint, $signature, $enrichedAlert, $nextCount, $dedupeRow->feedback_ticket_id);
                    $handledFingerprints[$fingerprint] = true;
                    $skipped++;

                    continue;
                }

                if ($nextCount < $minOccurrences) {
                    $this->updateDedupeOccurrence($fingerprint, $signature, $enrichedAlert, $nextCount, null);
                    $handledFingerprints[$fingerprint] = true;
                    $skipped++;

                    continue;
                }

                $ticket = $this->createTicket($enrichedAlert, $systemUser);
                $this->upsertDedupe($fingerprint, $signature, $ticket->id, $enrichedAlert, $nextCount);
                $this->notifyTicketCreated($ticket, $systemUser);
                $handledFingerprints[$fingerprint] = true;
                $created++;
            } catch (\Throwable $e) {
                report($e);
                $errors[] = ($alert['summary'] ?? 'log').': '.$e->getMessage();
            }
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'recurrence' => $recurrence,
            'errors' => $errors,
        ];
    }

    /**
     * @return list<string>
     */
    public function levelsAtOrAbove(string $minLevel): array
    {
        $minRank = self::LEVEL_RANK[strtolower($minLevel)] ?? self::LEVEL_RANK['error'];
        $levels = [];

        foreach (self::LEVEL_RANK as $name => $rank) {
            if ($rank >= $minRank) {
                $levels[] = $name;
            }
        }

        return $levels;
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string}  $alert
     * @return array{at: string, level: string, file: string, summary: string, content?: string|null}
     */
    private function enrichAlert(array $alert): array
    {
        if (! isset($alert['at'], $alert['file'], $alert['level'])) {
            return $alert;
        }

        $full = $this->logReader->findEntry(
            $alert['file'],
            $alert['at'],
            $alert['level'],
            $alert['summary'],
        );

        if ($full !== null) {
            return array_merge($alert, ['content' => $full['content'] ?? null]);
        }

        return $alert;
    }

    private function findOpenAutoLogTicket(string $fingerprint): ?FeedbackTicket
    {
        $row = DB::table('tb_log_feedback_ticket_dedupe')
            ->where('fingerprint', $fingerprint)
            ->whereNotNull('feedback_ticket_id')
            ->first();

        if ($row === null) {
            return null;
        }

        $ticket = FeedbackTicket::query()->find($row->feedback_ticket_id);
        if ($ticket === null || ! $ticket->isAutoFromLog()) {
            return null;
        }

        return in_array($ticket->status, [
            FeedbackTicket::STATUS_PENDING,
            FeedbackTicket::STATUS_IN_PROGRESS,
        ], true) ? $ticket : null;
    }

  private function isWithinDedupeWindow(object $row, int $hours): bool
    {
        if ($hours <= 0) {
            return false;
        }

        return Carbon::parse($row->last_triggered_at)->addHours($hours)->isFuture();
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string, content?: string|null}  $alert
     */
    private function recordRecurrence(
        FeedbackTicket $ticket,
        array $alert,
        string $fingerprint,
        string $signature,
        int $occurrenceCount,
    ): void {
        $this->updateDedupeOccurrence($fingerprint, $signature, $alert, $occurrenceCount, $ticket->id);
        $this->activityService->logLogRecurrence($ticket, $alert, $occurrenceCount);
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string}  $alert
     */
    private function updateDedupeOccurrence(
        string $fingerprint,
        string $signature,
        array $alert,
        int $occurrenceCount,
        ?int $ticketId,
    ): void {
        $now = now();
        $exists = DB::table('tb_log_feedback_ticket_dedupe')->where('fingerprint', $fingerprint)->exists();

        $row = [
            'log_level' => $alert['level'],
            'log_file' => $alert['file'],
            'log_summary' => $alert['summary'],
            'normalized_signature' => Str::limit($signature, 512, ''),
            'occurrence_count' => $occurrenceCount,
            'last_triggered_at' => $now,
            'updated_at' => $now,
        ];

        if ($ticketId !== null) {
            $row['feedback_ticket_id'] = $ticketId;
        }

        if ($exists) {
            DB::table('tb_log_feedback_ticket_dedupe')
                ->where('fingerprint', $fingerprint)
                ->update($row);
        } else {
            DB::table('tb_log_feedback_ticket_dedupe')->insert(array_merge($row, [
                'fingerprint' => $fingerprint,
                'feedback_ticket_id' => $ticketId,
                'created_at' => $now,
            ]));
        }
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string, content?: string|null}  $alert
     */
    private function createTicket(array $alert, User $systemUser): FeedbackTicket
    {
        $logBody = $alert['content'] ?? $alert['summary'];
        $levelLabel = strtoupper($alert['level']);
        $auditUrl = route('settings.audit-log', ['tab' => 'app']);

        $body = implode("\n", [
            FeedbackTicket::BODY_MARKER_AUTO_LOG,
            '',
            'ระดับ: '.$levelLabel,
            'เวลา: '.$alert['at'],
            'ไฟล์: '.$alert['file'],
            'สรุป: '.$alert['summary'],
            '',
            'ดู log: '.$auditUrl,
            '',
            '---',
            $logBody,
        ]);

        return DB::transaction(function () use ($systemUser, $alert, $body, $levelLabel) {
            $ticket = FeedbackTicket::create([
                'user_id' => $systemUser->id,
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => '[Log '.$levelLabel.'] '.Str::limit($alert['summary'], 180),
                'body' => $body,
                'status' => FeedbackTicket::STATUS_PENDING,
                'priority' => 'high',
                'page_url' => route('settings.audit-log', ['tab' => 'app']),
                'admin_note' => FeedbackTicket::ADMIN_NOTE_AUTO_LOG,
            ]);

            $this->activityService->logCreated($ticket);

            return $ticket;
        });
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string}  $alert
     */
    private function upsertDedupe(
        string $fingerprint,
        string $signature,
        int $ticketId,
        array $alert,
        int $occurrenceCount,
    ): void {
        $now = now();
        $exists = DB::table('tb_log_feedback_ticket_dedupe')->where('fingerprint', $fingerprint)->exists();

        $row = [
            'feedback_ticket_id' => $ticketId,
            'log_level' => $alert['level'],
            'log_file' => $alert['file'],
            'log_summary' => $alert['summary'],
            'normalized_signature' => Str::limit($signature, 512, ''),
            'occurrence_count' => $occurrenceCount,
            'last_triggered_at' => $now,
            'updated_at' => $now,
        ];

        if ($exists) {
            DB::table('tb_log_feedback_ticket_dedupe')
                ->where('fingerprint', $fingerprint)
                ->update($row);
        } else {
            DB::table('tb_log_feedback_ticket_dedupe')->insert(array_merge($row, [
                'fingerprint' => $fingerprint,
                'created_at' => $now,
            ]));
        }
    }

    private function notifyTicketCreated(FeedbackTicket $ticket, User $systemUser): void
    {
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        $this->notificationService->ticketCreated($ticket, $systemUser);
    }

    private function resolveSystemUser(): ?User
    {
        $configured = config('feedback.log_auto_ticket.system_user_id');
        if (is_int($configured) && $configured > 0) {
            $user = User::query()->where('id', $configured)->where('inactive', 0)->first();
            if ($user !== null) {
                return $user;
            }
        }

        $adminNames = config('role_hierarchy.admin_role_names', ['Admin', 'System Admin']);
        $admin = User::query()
            ->where('inactive', 0)
            ->whereHas('roles', fn ($query) => $query
                ->whereIn('name', $adminNames)
                ->where('inactive', 0))
            ->orderBy('id')
            ->first(['id', 'uname', 'email', 'inactive']);

        if ($admin !== null) {
            return $admin;
        }

        $managerIds = FeedbackManagerUserIds::resolve(null);
        if ($managerIds === []) {
            return null;
        }

        return User::query()
            ->where('inactive', 0)
            ->whereIn('id', array_slice($managerIds, 0, 1))
            ->first();
    }
}
