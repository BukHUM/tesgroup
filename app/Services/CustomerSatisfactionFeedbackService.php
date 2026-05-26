<?php

namespace App\Services;

use App\Models\CollectionSatisfaction;
use App\Models\FeedbackTicket;
use App\Models\Transaction;
use App\Models\User;
use App\Support\TransactionRefNo;
use Illuminate\Support\Facades\DB;

class CustomerSatisfactionFeedbackService
{
    public const ADMIN_NOTE_MARKER = 'auto:customer_satisfaction';

    public const BODY_MARKER = 'ระบบสร้างเคสอัตโนมัติจากแบบประเมินลูกค้า (ความพึงพอใจการเก็บขน)';

    public function __construct(
        private readonly FeedbackTicketActivityService $activityService,
        private readonly FeedbackNotificationService $notificationService,
        private readonly NotificationDispatcherService $notificationDispatcher,
    ) {}

    public function maybeCreateTicketForLowScore(CollectionSatisfaction $satisfaction): ?FeedbackTicket
    {
        if ($satisfaction->score > 2) {
            return null;
        }

        $transaction = $satisfaction->transaction()
            ->with(['hospital', 'driver'])
            ->first();

        if (! $transaction) {
            return null;
        }

        if ($this->findExistingTicket($transaction->id)) {
            return null;
        }

        $systemUser = $this->resolveSystemUser();
        if (! $systemUser) {
            return null;
        }

        $ref = TransactionRefNo::display($transaction->ref_no, $transaction->id);

        $ticket = DB::transaction(function () use ($satisfaction, $transaction, $systemUser, $ref) {
            $hospitalName = $transaction->hospital?->hospital_name ?? '—';
            $driverName = $transaction->driver?->full_name
                ?: $transaction->driver?->uname
                ?: '—';

            $bodyLines = [
                self::BODY_MARKER,
                '',
                'รหัสงาน: '.$ref,
                'โรงพยาบาล: '.$hospitalName,
                'พนักงานขับรถ: '.$driverName,
                'คะแนน: '.$satisfaction->score.'/5',
                'วันที่ประเมิน: '.($satisfaction->submitted_at?->format('Y-m-d H:i:s') ?? '—'),
                '',
                'ความคิดเห็นลูกค้า:',
                $satisfaction->comment ? trim($satisfaction->comment) : '(ไม่มี)',
                '',
                'transaction_id: '.$transaction->id,
            ];

            $ticket = FeedbackTicket::create([
                'user_id' => $systemUser->id,
                'type' => FeedbackTicket::TYPE_CUSTOMER_SATISFACTION,
                'subject' => '[ประเมินลูกค้า '.$satisfaction->score.'/5] '.$hospitalName.' — '.$ref,
                'body' => implode("\n", $bodyLines),
                'status' => FeedbackTicket::STATUS_PENDING,
                'priority' => 'high',
                'page_url' => route('transactions.show', $transaction->id),
                'admin_note' => self::ADMIN_NOTE_MARKER.':tx='.$transaction->id,
            ]);

            $this->activityService->logCreated($ticket);

            return $ticket;
        });

        $this->notificationService->ticketCreated($ticket, $systemUser);

        $this->notificationDispatcher->dispatch(
            'customer_satisfaction_low_score',
            'ความพึงพอใจต่ำจากลูกค้า',
            'รายการ '.$ref.' ได้คะแนน '.$satisfaction->score.'/5 — เปิดเคส feedback #'.$ticket->id,
            [
                'transaction_id' => $transaction->id,
                'feedback_ticket_id' => $ticket->id,
                'score' => $satisfaction->score,
                'hospital_name' => $transaction->hospital?->hospital_name,
            ],
        );

        return $ticket;
    }

    private function findExistingTicket(int $transactionId): bool
    {
        $needle = self::ADMIN_NOTE_MARKER.':tx='.$transactionId;

        return FeedbackTicket::query()
            ->where('admin_note', $needle)
            ->exists();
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
