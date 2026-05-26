<?php

namespace App\Services;

use App\Models\CollectionSatisfaction;
use App\Models\Transaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CollectionSurveyService
{
    public function __construct(
        private readonly CustomerSatisfactionFeedbackService $customerSatisfactionFeedback,
        private readonly SurveyMediaStorageService $surveyMediaStorage,
    ) {}
    /**
     * ตั้งค่า survey token บน model (ยังไม่ save) — ใช้ร่วมกับ checkOut save ครั้งเดียว
     */
    public function prepareSurveyToken(Transaction $transaction): string
    {
        if ($transaction->survey_token && $this->canSubmit($transaction)) {
            return $transaction->survey_token;
        }

        $transaction->survey_token = Str::random(48);
        $transaction->survey_expires_at = now()->addDays((int) config('line.survey.token_ttl_days', 30));

        return $transaction->survey_token;
    }

    public function ensureSurveyToken(Transaction $transaction): string
    {
        $token = $this->prepareSurveyToken($transaction);

        if ($transaction->isDirty(['survey_token', 'survey_expires_at'])) {
            $transaction->save();
        }

        return $token;
    }

    public function surveyUrl(Transaction $transaction): string
    {
        $token = $transaction->survey_token ?: $this->ensureSurveyToken($transaction);

        return url('/survey/'.$token);
    }

    public function findByToken(string $token): ?Transaction
    {
        return Transaction::query()
            ->where('survey_token', $token)
            ->where('inactive', 0)
            ->first();
    }

    public function hasSubmitted(Transaction $transaction): bool
    {
        return CollectionSatisfaction::query()
            ->where('transaction_id', $transaction->id)
            ->exists();
    }

    public function canSubmit(Transaction $transaction): bool
    {
        if ($transaction->inactive || ! $transaction->survey_token) {
            return false;
        }

        if ($this->hasSubmitted($transaction)) {
            return false;
        }

        if ($transaction->survey_expires_at && $transaction->survey_expires_at->isPast()) {
            return false;
        }

        return (bool) $transaction->hospital_checked_out_at;
    }

    /**
     * @param  array<int, UploadedFile>  $mediaFiles
     * @return array{ok: bool, message: string, media_count?: int}
     */
    public function submit(
        Transaction $transaction,
        int $score,
        ?string $comment = null,
        ?string $lineUserId = null,
        array $mediaFiles = [],
    ): array {
        if (! $transaction->hospital_checked_out_at) {
            return ['ok' => false, 'message' => 'ยังไม่เช็คเอาท์จากโรงพยาบาล'];
        }

        if ($this->hasSubmitted($transaction)) {
            return ['ok' => false, 'message' => 'ส่งแบบประเมินแล้ว'];
        }

        if ($transaction->survey_expires_at && $transaction->survey_expires_at->isPast()) {
            return ['ok' => false, 'message' => 'ลิงก์ประเมินหมดอายุแล้ว'];
        }

        $min = (int) config('line.survey.score_min', 1);
        $max = (int) config('line.survey.score_max', 5);
        if ($score < $min || $score > $max) {
            return ['ok' => false, 'message' => "กรุณาเลือกคะแนน {$min}-{$max}"];
        }

        $maxItems = (int) config('survey.media.max_items', 6);
        if (count($mediaFiles) > $maxItems) {
            return ['ok' => false, 'message' => 'แนบได้ไม่เกิน '.$maxItems.' ไฟล์'];
        }

        try {
            $satisfaction = DB::transaction(function () use ($transaction, $score, $comment, $lineUserId, $mediaFiles) {
                $satisfaction = CollectionSatisfaction::create([
                    'transaction_id' => $transaction->id,
                    'score' => $score,
                    'comment' => $comment ? trim($comment) : null,
                    'line_user_id' => $lineUserId,
                    'submitted_at' => now(),
                ]);

                if ($mediaFiles !== []) {
                    $this->surveyMediaStorage->storeMany($satisfaction, $mediaFiles);
                }

                return $satisfaction->fresh('media');
            });
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }

        try {
            $this->customerSatisfactionFeedback->maybeCreateTicketForLowScore($satisfaction);
        } catch (\Throwable $e) {
            Log::warning('customer_satisfaction feedback ticket failed', [
                'transaction_id' => $transaction->id,
                'satisfaction_id' => $satisfaction->id,
                'message' => $e->getMessage(),
            ]);
        }

        return [
            'ok' => true,
            'message' => 'ขอบคุณสำหรับการประเมิน',
            'media_count' => $satisfaction->media->count(),
        ];
    }
}
