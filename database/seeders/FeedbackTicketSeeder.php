<?php

namespace Database\Seeders;

use App\Models\FeedbackTicket;
use App\Models\User;
use App\Services\FeedbackTicketActivityService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FeedbackTicketSeeder extends Seeder
{
    /**
     * สร้างคำขอแจ้งปัญหา / ขอฟีเจอร์ตัวอย่าง 10 รายการ
     *
     * รัน: php artisan db:seed --class=FeedbackTicketSeeder
     */
    public function run(): void
    {
        $users = User::query()
            ->where('inactive', 0)
            ->get();

        if ($users->isEmpty()) {
            $this->command->warn('ไม่พบผู้ใช้ในระบบ — กรุณารัน UserSeeder ก่อน');

            return;
        }

        $admin = User::query()
            ->where('email', 'admin@tesgroup.com')
            ->first() ?? $users->first();

        $statuses = [
            FeedbackTicket::STATUS_PENDING,
            FeedbackTicket::STATUS_PENDING,
            FeedbackTicket::STATUS_PENDING,
            FeedbackTicket::STATUS_IN_PROGRESS,
            FeedbackTicket::STATUS_IN_PROGRESS,
            FeedbackTicket::STATUS_IN_PROGRESS,
            FeedbackTicket::STATUS_CLOSED,
            FeedbackTicket::STATUS_CLOSED,
            FeedbackTicket::STATUS_CLOSED,
            FeedbackTicket::STATUS_CLOSED,
        ];
        shuffle($statuses);

        $samples = [
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'หน้ารายการขนส่งไม่แสดงผลหลังกรองวันที่',
                'body' => "ขั้นตอนที่ทำ:\n1. เข้าเมนูรายการขนส่ง\n2. เลือกช่วงวันที่ 01/05/2026 – 15/05/2026\n3. กดค้นหา\n\nผลที่คาดหวัง: แสดงรายการในช่วงวันที่\nสิ่งที่เกิดขึ้นจริง: ตารางว่างเปล่า แม้มีข้อมูลในฐานข้อมูล",
                'priority' => 'high',
                'page_url' => '/transactions',
            ],
            [
                'type' => FeedbackTicket::TYPE_FEATURE,
                'subject' => 'ขอเพิ่มการส่งออก Excel รายงานมูลฝอยรายเดือน',
                'body' => "ต้องการปุ่ม Export Excel ในหน้ารายงานสรุปมูลฝอย\n- แยกตามโรงพยาบาล\n- รวมน้ำหนักสุทธิและจำนวนเที่ยว\n- รองรับภาษาไทยในหัวคอลัมน์",
                'priority' => 'normal',
                'page_url' => '/reports',
            ],
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'แอปมือถือสแกน QR แล้วขึ้น "ไม่พบถัง"',
                'body' => "อุปกรณ์: Android Emulator\nเวอร์ชันแอป: ล่าสุดจาก dev branch\n\nสแกน QR ถังที่สร้างจากระบบเว็บแล้ว ขึ้นข้อความไม่พบถัง ทั้งที่ถัง active ในเมนูจัดการถัง",
                'priority' => 'high',
                'page_url' => null,
            ],
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'พิมพ์ใบเสร็จ POS ตัวอักษรไทยเพี้ยน',
                'body' => "เชื่อมต่อเครื่องพิมพ์ Bluetooth แล้วพิมพ์ใบเสร็จจากหน้าชั่งน้ำหนักครั้งที่ 1\nชื่อโรงพยาบาลและชื่อขยะแสดงเป็นตัวอักษรแปลก ๆ",
                'priority' => 'normal',
                'page_url' => '/printers',
            ],
            [
                'type' => FeedbackTicket::TYPE_FEATURE,
                'subject' => 'ขอแจ้งเตือน LINE เมื่อมีรายการรออนุมัติ',
                'body' => "เมื่อมีรายการขนส่งสถานะรออนุมัติ อยากให้ส่งข้อความไปกลุ่ม LINE ของหน่วยงาน\nตั้งค่า Webhook URL ได้จากหน้าตั้งค่าระบบ",
                'priority' => 'low',
                'page_url' => '/settings',
            ],
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'อัปโหลดรูปเอกสาร A5 แล้ว preview ไม่ขึ้น',
                'body' => "อัปโหลดไฟล์ JPEG ขนาด 1.2 MB ในหน้าเอกสารรูป A5\nระบบบันทึกสำเร็จ แต่ thumbnail ไม่แสดง และกดดาวน์โหลดได้ไฟล์ว่าง",
                'priority' => 'normal',
                'page_url' => '/documents',
            ],
            [
                'type' => FeedbackTicket::TYPE_FEATURE,
                'subject' => 'ขอ Dashboard สรุปเที่ยวขนส่งรายสัปดาห์',
                'body' => "อยากเห็นกราฟแท่งจำนวนเที่ยวต่อวัน และเปรียบเทียบกับสัปดาห์ก่อน\nกรองตามโรงงานกำจัดได้",
                'priority' => 'normal',
                'page_url' => '/dashboard',
            ],
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'เมนู Audit Log โหลดช้าเมื่อเลือกช่วง 30 วัน',
                'body' => "เปิดหน้า Audit Log แล้วเลือกช่วง 30 วัน หน้าเว็บค้างนานกว่า 20 วินาที\nขอปรับ pagination หรือ index ฐานข้อมูล",
                'priority' => 'low',
                'page_url' => '/settings/audit-log',
            ],
            [
                'type' => FeedbackTicket::TYPE_FEATURE,
                'subject' => 'ขอให้ค้นหาโรงพยาบาลแบบ autocomplete',
                'body' => "ในฟอร์มสร้างรายการขนส่ง ช่องเลือกโรงพยาบาลมีรายการยาว\nต้องการพิมพ์ค้นหาแล้ว filter แบบ autocomplete",
                'priority' => 'normal',
                'page_url' => '/hospitals',
            ],
            [
                'type' => FeedbackTicket::TYPE_BUG,
                'subject' => 'ล็อกอินครั้งแรกหลังรีเซ็ตรหัสผ่าน redirect ผิดหน้า',
                'body' => "รีเซ็ตรหัสผ่านผู้ใช้จากเมนูจัดการผู้ใช้\nผู้ใช้ล็อกอินครั้งแรกด้วยรหัสใหม่ ถูกพาไปหน้า 404 แทนหน้า Dashboard",
                'priority' => 'high',
                'page_url' => '/login',
            ],
        ];

        $adminNotes = [
            FeedbackTicket::STATUS_IN_PROGRESS => [
                'รับเรื่องแล้ว กำลังตรวจสอบกับทีมพัฒนา จะอัปเดตความคืบหน้าภายใน 2–3 วันทำการ',
                'ทีมกำลัง reproduce ปัญหาในสภาพแวดล้อมทดสอบ',
                'อยู่ระหว่างประเมินความเป็นไปได้และแผนพัฒนา',
            ],
            FeedbackTicket::STATUS_CLOSED => [
                'แก้ไขแล้วในเวอร์ชันล่าสุด — กรุณา hard refresh (Ctrl+F5) แล้วทดสอบอีกครั้ง',
                'ปิดคำขอ: เป็นข้อจำกัดของเครื่องพิมพ์ แนะนำตั้งค่า charset UTF-8 ตามคู่มือในเมนูช่วยเหลือ',
                'ดำเนินการเสร็จแล้ว ขอบคุณที่แจ้งปัญหา',
                'ฟีเจอร์นี้อยู่ในแผนพัฒนา Q3 — จะแจ้งเมื่อพร้อมใช้งาน',
            ],
        ];

        FeedbackTicket::query()->each(function (FeedbackTicket $ticket) {
            $ticket->delete();
        });

        $priorities = ['low', 'normal', 'high'];
        $activityService = app(FeedbackTicketActivityService::class);

        foreach ($samples as $index => $sample) {
            $status = $statuses[$index];
            $reporter = $users->random();
            $daysAgo = random_int(1, 28);
            $createdAt = Carbon::now()->subDays($daysAgo)->subHours(random_int(0, 12))->subMinutes(random_int(0, 59));

            $adminNote = null;
            $updatedBy = null;
            $updatedAt = $createdAt->copy();

            if ($status === FeedbackTicket::STATUS_IN_PROGRESS) {
                $adminNote = $adminNotes[FeedbackTicket::STATUS_IN_PROGRESS][array_rand($adminNotes[FeedbackTicket::STATUS_IN_PROGRESS])];
                $updatedBy = $admin->id;
                $updatedAt = $createdAt->copy()->addDays(random_int(1, 3));
            } elseif ($status === FeedbackTicket::STATUS_CLOSED) {
                $adminNote = $adminNotes[FeedbackTicket::STATUS_CLOSED][array_rand($adminNotes[FeedbackTicket::STATUS_CLOSED])];
                $updatedBy = $admin->id;
                $updatedAt = $createdAt->copy()->addDays(random_int(3, 10));
            }

            $ticket = FeedbackTicket::create([
                'user_id' => $reporter->id,
                'type' => $sample['type'],
                'subject' => $sample['subject'],
                'body' => $sample['body'],
                'status' => FeedbackTicket::STATUS_PENDING,
                'page_url' => $sample['page_url'],
                'priority' => $sample['priority'] ?? $priorities[array_rand($priorities)],
                'admin_note' => $adminNote,
                'updated_by' => $updatedBy,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);

            $activityService->logCreated($ticket);

            if ($status !== FeedbackTicket::STATUS_PENDING && $updatedBy) {
                $midAt = $createdAt->copy()->addDays(1);
                $activityService->logStatusChange(
                    $ticket,
                    $admin,
                    FeedbackTicket::STATUS_PENDING,
                    FeedbackTicket::STATUS_IN_PROGRESS
                );
                $ticket->activities()->latest('id')->first()?->update([
                    'created_at' => $midAt,
                    'updated_at' => $midAt,
                ]);

                if ($adminNote) {
                    $comment = $activityService->logComment($ticket, $admin, $adminNote);
                    $comment->update(['created_at' => $midAt->copy()->addHours(2), 'updated_at' => $midAt->copy()->addHours(2)]);
                }

                if ($status === FeedbackTicket::STATUS_CLOSED) {
                    $activityService->logStatusChange(
                        $ticket,
                        $admin,
                        FeedbackTicket::STATUS_IN_PROGRESS,
                        FeedbackTicket::STATUS_CLOSED
                    );
                    $ticket->activities()->latest('id')->first()?->update([
                        'created_at' => $updatedAt,
                        'updated_at' => $updatedAt,
                    ]);
                }

                $ticket->update([
                    'status' => $status,
                    'updated_by' => $updatedBy,
                    'updated_at' => $updatedAt,
                ]);
            }
        }

        $counts = FeedbackTicket::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $this->command->info('สร้างคำขอแจ้งปัญหาตัวอย่าง 10 รายการเรียบร้อย');
        $this->command->line('  รอดำเนินการ: '.($counts[FeedbackTicket::STATUS_PENDING] ?? 0));
        $this->command->line('  กำลังดำเนินการ: '.($counts[FeedbackTicket::STATUS_IN_PROGRESS] ?? 0));
        $this->command->line('  ปิดแล้ว: '.($counts[FeedbackTicket::STATUS_CLOSED] ?? 0));
        $this->command->line('ดูที่เมนู แจ้งปัญหา → จัดการคำขอ (แอดมิน) หรือ คำขอของฉัน');
    }
}
