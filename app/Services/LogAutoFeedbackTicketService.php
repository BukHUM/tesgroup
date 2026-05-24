<?php

namespace App\Services;

use App\Models\FeedbackTicket;
use App\Models\User;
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

    public function maxPerRun(): int
    {
        return max(1, (int) config('feedback.log_auto_ticket.max_per_run', 5));
    }

    public function minLevel(): string
    {
        return strtolower((string) config('feedback.log_auto_ticket.min_level', 'error'));
    }

    /**
     * @return array{created: int, skipped: int, disabled?: bool, errors: list<string>}
     */
    public function process(): array
    {
        if (! $this->isEnabled()) {
            return ['created' => 0, 'skipped' => 0, 'disabled' => true, 'errors' => []];
        }

        $systemUser = $this->resolveSystemUser();
        if ($systemUser === null) {
            return [
                'created' => 0,
                'skipped' => 0,
                'errors' => ['ไม่พบผู้ใช้ระบบสำหรับสร้างเคส — ตั้ง FEEDBACK_LOG_AUTO_USER_ID หรือให้มีผู้ดูแล feedback'],
            ];
        }

        $scanLimit = max(10, (int) config('feedback.log_auto_ticket.scan_limit', 100));
        $alerts = $this->logReader->scanAlerts($scanLimit, $this->levelsAtOrAbove($this->minLevel()));

        $created = 0;
        $skipped = 0;
        $errors = [];
        $dedupeHours = $this->dedupeHours();

        foreach ($alerts as $alert) {
            if ($created >= $this->maxPerRun()) {
                break;
            }

            $fingerprint = $this->fingerprint($alert);

            if ($this->isWithinDedupeWindow($fingerprint, $dedupeHours)) {
                $skipped++;

                continue;
            }

            try {
                $ticket = $this->createTicket($alert, $systemUser);
                $this->upsertDedupe($fingerprint, $ticket->id, $alert);
                $this->notificationService->ticketCreated($ticket, $systemUser);
                $created++;
            } catch (\Throwable $e) {
                report($e);
                $errors[] = ($alert['summary'] ?? 'log').': '.$e->getMessage();
            }
        }

        return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
    }

    public function fingerprint(array $alert): string
    {
        $key = strtolower(($alert['level'] ?? '').'|'.($alert['file'] ?? '').'|'.($alert['summary'] ?? ''));

        return hash('sha256', $key);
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

    private function isWithinDedupeWindow(string $fingerprint, int $hours): bool
    {
        $row = DB::table('tb_log_feedback_ticket_dedupe')
            ->where('fingerprint', $fingerprint)
            ->first();

        if ($row === null) {
            return false;
        }

        return now()->diffInHours($row->last_triggered_at) < $hours;
    }

    /**
     * @param  array{at: string, level: string, file: string, summary: string}  $alert
     */
    private function createTicket(array $alert, User $systemUser): FeedbackTicket
    {
        $full = $this->logReader->findEntry(
            $alert['file'],
            $alert['at'],
            $alert['level'],
            $alert['summary'],
        );

        $logBody = $full['content'] ?? $alert['summary'];
        $levelLabel = strtoupper($alert['level']);
        $auditUrl = route('settings.audit-log', ['tab' => 'app']);

        $body = implode("\n", [
            'ระบบสร้างเคสอัตโนมัติจาก log แอปพลิเคชัน',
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

        $priority = 'high';

        return DB::transaction(function () use ($systemUser, $alert, $body, $priority, $levelLabel) {
            $ticket = FeedbackTicket::create([
                'user_id' => $systemUser->id,
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => '[Log '.$levelLabel.'] '.Str::limit($alert['summary'], 180),
                'body' => $body,
                'status' => FeedbackTicket::STATUS_PENDING,
                'priority' => $priority,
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
    private function upsertDedupe(string $fingerprint, int $ticketId, array $alert): void
    {
        $now = now();
        $exists = DB::table('tb_log_feedback_ticket_dedupe')->where('fingerprint', $fingerprint)->exists();

        $row = [
            'feedback_ticket_id' => $ticketId,
            'log_level' => $alert['level'],
            'log_file' => $alert['file'],
            'log_summary' => $alert['summary'],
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

    private function resolveSystemUser(): ?User
    {
        $configured = config('feedback.log_auto_ticket.system_user_id');
        if (is_int($configured) && $configured > 0) {
            $user = User::query()->where('id', $configured)->where('inactive', 0)->first();
            if ($user !== null) {
                return $user;
            }
        }

        return User::query()
            ->where('inactive', 0)
            ->orderBy('id')
            ->get()
            ->first(fn (User $user) => $user->canManageFeedbackTickets());
    }
}
