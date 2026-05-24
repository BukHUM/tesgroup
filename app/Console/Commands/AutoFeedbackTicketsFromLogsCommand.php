<?php

namespace App\Console\Commands;

use App\Services\LogAutoFeedbackTicketService;
use Illuminate\Console\Command;

class AutoFeedbackTicketsFromLogsCommand extends Command
{
    protected $signature = 'logs:auto-feedback-tickets';

    protected $description = 'สร้างเคส Feedback อัตโนมัติจาก log แอป (error ขึ้นไป, dedupe ตามการตั้งค่า)';

    public function handle(LogAutoFeedbackTicketService $service): int
    {
        if (! $service->isEnabled()) {
            $this->info('ปิดใช้งาน — เปิดได้ที่ Audit Log → Log แอป หรือ FEEDBACK_LOG_AUTO_TICKET_ENABLED=true');

            return self::SUCCESS;
        }

        $result = $service->process();

        if (! empty($result['disabled'])) {
            return self::SUCCESS;
        }

        foreach ($result['errors'] as $error) {
            $this->error($error);
        }

        $this->info(sprintf(
            'เสร็จสิ้น — สร้างเคส %d รายการ, ข้าม %d รายการ, บันทึกการเกิดซ้ำ %d รายการ',
            $result['created'],
            $result['skipped'],
            $result['recurrence'] ?? 0,
        ));

        return empty($result['errors']) ? self::SUCCESS : self::FAILURE;
    }
}
