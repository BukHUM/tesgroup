<?php

namespace App\Services;

use App\Models\FeedbackTicket;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

/**
 * ป้องกันการสร้างเคส Feedback ซ้ำจาก double-click หรือ request พร้อมกัน
 */
class FeedbackTicketSubmissionGuard
{
    public function dedupeSeconds(): int
    {
        return max(30, (int) config('feedback.submission.dedupe_seconds', 120));
    }

    public function lockSeconds(): int
    {
        return max(5, (int) config('feedback.submission.lock_seconds', 15));
    }

    public function contentFingerprint(int $userId, string $type, string $subject, string $bodyHtml): string
    {
        return hash('sha256', implode('|', [
            $userId,
            $type,
            $this->normalizeSubject($subject),
            $this->bodyPlainHash($bodyHtml),
        ]));
    }

    public function bodyPlainHash(string $bodyHtml): string
    {
        return hash('sha256', $this->normalizeBodyPlain($bodyHtml));
    }

    public function normalizeBodyPlain(string $bodyHtml): string
    {
        $plain = strip_tags($bodyHtml);
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return mb_strtolower(trim($plain));
    }

    public function normalizeSubject(string $subject): string
    {
        return mb_strtolower(trim($subject));
    }

    public function acquireStoreLock(int $userId, string $type, string $subject, string $bodyHtml): Lock
    {
        $fingerprint = $this->contentFingerprint($userId, $type, $subject, $bodyHtml);
        $key = 'feedback:store:'.$userId.':'.substr($fingerprint, 0, 32);

        return Cache::lock($key, $this->lockSeconds());
    }

    public function findRecentDuplicate(
        int $userId,
        string $type,
        string $subject,
        string $bodyHtml
    ): ?FeedbackTicket {
        $bodyHash = $this->bodyPlainHash($bodyHtml);
        $cutoff = now()->subSeconds($this->dedupeSeconds());

        $candidates = FeedbackTicket::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('subject', $subject)
            ->whereNull('merged_into_id')
            ->where('created_at', '>=', $cutoff)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        foreach ($candidates as $ticket) {
            if ($this->bodyPlainHash((string) $ticket->body) === $bodyHash) {
                return $ticket;
            }
        }

        return null;
    }
}
