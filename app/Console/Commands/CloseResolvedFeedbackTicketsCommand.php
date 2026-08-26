<?php

namespace App\Console\Commands;

use App\Services\FeedbackTicketAutoCloseService;
use Illuminate\Console\Command;

class CloseResolvedFeedbackTicketsCommand extends Command
{
    protected $signature = 'feedback:auto-close-resolved
                            {--hours= : Override ชั่วโมงรอตอบกลับจากผู้แจ้ง (ค่าเริ่มต้นจาก config)}
                            {--dry-run : แสดงรายการที่จะปิดโดยไม่บันทึก}';

    protected $description = 'ปิดเคสคำขอที่สถานะแก้ไขแล้วและผู้แจ้งไม่ตอบกลับภายในเวลาที่กำหนด';

    public function handle(FeedbackTicketAutoCloseService $autoClose): int
    {
        try {
            return $this->runAutoClose($autoClose);
        } catch (\Throwable $e) {
            report($e);
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function runAutoClose(FeedbackTicketAutoCloseService $autoClose): int
    {
        if (! $autoClose->isEnabled() && ! $this->option('dry-run')) {
            $this->warn('การปิดเคสอัตโนมัติถูกปิดใน config (feedback.auto_close.enabled).');

            return self::SUCCESS;
        }

        $hoursOption = $this->option('hours');
        if ($hoursOption !== null && $hoursOption !== '') {
            config(['feedback.auto_close.resolved_hours' => max(1, (int) $hoursOption)]);
        }

        $hours = $autoClose->resolvedHours();
        $this->info("ตรวจคำขอสถานะแก้ไขแล้ว ที่ผู้แจ้งไม่ตอบกลับเกิน {$hours} ชม.");

        if ($this->option('dry-run')) {
            $count = 0;
            \App\Models\FeedbackTicket::query()
                ->where('status', \App\Models\FeedbackTicket::STATUS_RESOLVED)
                ->orderBy('id')
                ->chunkById(50, function ($tickets) use ($autoClose, &$count) {
                    foreach ($tickets as $ticket) {
                        $ticket->loadMissing('activities');
                        if ($autoClose->isEligibleForAutoClose($ticket)) {
                            $resolvedAt = $autoClose->resolvedAt($ticket);
                            $this->line(sprintf(
                                '  #%d — %s (resolved %s)',
                                $ticket->id,
                                $ticket->subject,
                                $resolvedAt?->format('d/m/Y H:i') ?? '-'
                            ));
                            $count++;
                        }
                    }
                });

            $this->info("dry-run: จะปิด {$count} รายการ");

            return self::SUCCESS;
        }

        $result = $autoClose->closeEligibleTickets();

        $this->info(sprintf(
            'ปิดเคสอัตโนมัติ %d รายการ (ข้าม %d รายการ)',
            $result['closed'],
            $result['skipped']
        ));

        return self::SUCCESS;
    }
}
