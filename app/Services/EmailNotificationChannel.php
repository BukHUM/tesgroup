<?php

namespace App\Services;

use App\Mail\SystemNotificationMail;
use App\Mail\TestNotificationMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class EmailNotificationChannel
{
    public const MAILER = 'notification_settings';

    public function __construct(
        private readonly ChannelSettingsService $channelSettings,
    ) {}

    /**
     * @param  array<string, mixed>|null  $overrides  ค่าจากฟอร์มทดสอบ (ไม่บันทึก DB)
     */
    public function applyRuntimeConfig(?array $overrides = null): void
    {
        $resolve = function (string $key, mixed $default = null) use ($overrides): mixed {
            if (is_array($overrides) && array_key_exists($key, $overrides)) {
                return $overrides[$key];
            }

            return $this->channelSettings->get('email', $key, $default);
        };

        $mailer = (string) $resolve('mailer', 'smtp');
        $encryption = (string) $resolve('encryption', 'tls');
        $enc = $encryption === 'none' ? null : $encryption;

        if ($mailer === 'log') {
            config([
                'mail.mailers.'.self::MAILER => config('mail.mailers.log'),
                'mail.from.address' => $resolve('from_address') ?? config('mail.from.address'),
                'mail.from.name' => $resolve('from_name') ?? config('mail.from.name'),
            ]);

            return;
        }

        config([
            'mail.mailers.'.self::MAILER => [
                'transport' => 'smtp',
                'host' => $resolve('host'),
                'port' => (int) $resolve('port', 587),
                'encryption' => $enc,
                'username' => $resolve('username'),
                'password' => $resolve('password'),
                'timeout' => null,
                'local_domain' => parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST),
            ],
            'mail.from.address' => $resolve('from_address') ?? config('mail.from.address'),
            'mail.from.name' => $resolve('from_name') ?? config('mail.from.name'),
        ]);
    }

    /**
     * ทดสอบเชื่อมต่อ SMTP (เชื่อมต่อ + login) โดยไม่ส่งอีเมลจริง
     *
     * @param  array<string, mixed>  $settings
     * @return array{ok: bool, message: string}
     */
    public function testSmtpConnection(array $settings): array
    {
        $mailer = (string) ($settings['mailer'] ?? 'smtp');
        if ($mailer === 'log') {
            return [
                'ok' => true,
                'message' => 'Mailer แบบ Log ไม่ต้องเชื่อมต่อ SMTP — ข้อความจะเขียนลง laravel.log',
            ];
        }

        $host = trim((string) ($settings['host'] ?? ''));
        if ($host === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุ SMTP host'];
        }

        $username = trim((string) ($settings['username'] ?? ''));
        if ($username === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุ Username (อีเมล Gmail)'];
        }

        $password = (string) ($settings['password'] ?? '');
        if ($password === '') {
            return ['ok' => false, 'message' => 'กรุณาระบุ Password (App Password) หรือบันทึกรหัสผ่านไว้ก่อน'];
        }

        $port = (int) ($settings['port'] ?? 587);
        $encryption = (string) ($settings['encryption'] ?? 'tls');

        try {
            $transport = $this->createSmtpTransport($host, $port, $encryption, $username, $password);
            $transport->start();
            $transport->stop();

            return [
                'ok' => true,
                'message' => 'เชื่อมต่อ SMTP สำเร็จ ('.$host.':'.$port.', '.strtoupper($encryption).') — พร้อมส่งอีเมล',
            ];
        } catch (TransportExceptionInterface $e) {
            return ['ok' => false, 'message' => $this->friendlySmtpError($e)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $this->friendlySmtpError($e)];
        }
    }

    private function createSmtpTransport(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $password,
    ): EsmtpTransport {
        $useImplicitSsl = $encryption === 'ssl';

        $transport = new EsmtpTransport($host, $port, $useImplicitSsl ? true : false);

        if ($encryption === 'none') {
            $transport->setAutoTls(false);
        } elseif ($encryption === 'tls') {
            $transport->setAutoTls(true);
        }

        $transport->setUsername($username);
        $transport->setPassword($password);

        return $transport;
    }

    private function friendlySmtpError(\Throwable $e): string
    {
        $message = trim($e->getMessage());
        $lower = strtolower($message);

        if (str_contains($lower, '535') || str_contains($lower, 'authentication') || str_contains($lower, 'credentials')) {
            return 'ยืนยันตัวตนไม่สำเร็จ — ตรวจสอบ Username และ App Password ของ Gmail (ไม่ใช่รหัสเข้า Gmail ปกติ)';
        }

        if (str_contains($lower, 'starttls') || str_contains($lower, 'ssl') || str_contains($lower, 'tls')) {
            return 'เชื่อมต่อได้แต่เข้ารหัสไม่สำเร็จ — ลอง Port 587 + TLS หรือ Port 465 + SSL';
        }

        if (str_contains($lower, 'connection') || str_contains($lower, 'timed out') || str_contains($lower, 'could not be established')) {
            return 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ — ตรวจสอบ Host, Port และไฟร์วอลล์';
        }

        return $message !== '' ? $message : 'ไม่สามารถเชื่อมต่อ SMTP ได้';
    }

    public function canSend(): bool
    {
        if (! $this->channelSettings->getBool('email', 'enabled', false)) {
            return false;
        }

        $mailer = (string) $this->channelSettings->get('email', 'mailer', 'smtp');

        return $mailer === 'log' || filled($this->channelSettings->getString('email', 'host'));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function sendEvent(string $to, string $subject, string $body, string $eventKey, array $meta = []): void
    {
        try {
            $this->applyRuntimeConfig();
            Mail::mailer(self::MAILER)->to($to)->send(new SystemNotificationMail($subject, $body));
            $this->logDelivery($to, 'sent', null, $eventKey, $subject, $meta);
        } catch (\Throwable $e) {
            $this->logDelivery($to, 'failed', $e->getMessage(), $eventKey, $subject, $meta);
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTest(string $to): array
    {
        if (! $this->channelSettings->getBool('email', 'enabled', false)) {
            return ['ok' => false, 'message' => 'ยังไม่ได้เปิดใช้งานอีเมล'];
        }

        $mailer = (string) $this->channelSettings->get('email', 'mailer', 'smtp');
        if ($mailer === 'smtp' && ! filled($this->channelSettings->getString('email', 'host'))) {
            return ['ok' => false, 'message' => 'ยังไม่ได้ตั้งค่า SMTP host'];
        }

        try {
            $this->applyRuntimeConfig();
            Mail::mailer(self::MAILER)->to($to)->send(new TestNotificationMail);
            $this->logDelivery($to, 'sent', null, 'test', '[TES] ทดสอบการส่งอีเมลจากระบบ');

            return ['ok' => true, 'message' => 'ส่งอีเมลทดสอบไปที่ '.$to.' แล้ว'];
        } catch (\Throwable $e) {
            $this->logDelivery($to, 'failed', $e->getMessage(), 'test', '[TES] ทดสอบการส่งอีเมลจากระบบ');

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    /**
     * บันทึกเมื่อไม่ส่ง (ไม่มีผู้รับ / ช่องทางปิด) — ให้เห็นในประวัติการส่ง
     */
    public function logSkipped(string $eventKey, string $reason, ?string $subject = null, ?array $meta = null): void
    {
        $this->logDelivery('-', 'skipped', $reason, $eventKey, $subject, $meta);
    }

    private function logDelivery(
        string $recipient,
        string $status,
        ?string $error,
        ?string $eventKey,
        ?string $subject = null,
        ?array $meta = null,
    ): void {
        DB::table('tb_notification_delivery_log')->insert([
            'channel' => 'email',
            'event_key' => $eventKey,
            'recipient' => $recipient,
            'subject' => $subject,
            'status' => $status,
            'error_message' => $error,
            'meta' => $meta !== null ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            'created_at' => now(),
        ]);
    }
}
