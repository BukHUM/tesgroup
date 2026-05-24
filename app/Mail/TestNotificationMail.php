<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[TES] ทดสอบการส่งอีเมลจากระบบ',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>นี่คืออีเมลทดสอบจาก <strong>TES Group</strong> (ตั้งค่าการแจ้งเตือน)</p>'
                .'<p>หากคุณได้รับข้อความนี้ แสดงว่าการตั้งค่า SMTP ใช้งานได้</p>',
        );
    }
}
