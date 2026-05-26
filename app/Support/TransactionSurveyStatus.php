<?php

namespace App\Support;

use App\Models\CollectionSatisfaction;

/**
 * สถานะแบบประเมินลูกค้าสำหรับรายการเก็บขน (หลังเช็คเอาท์).
 */
final class TransactionSurveyStatus
{
    public const FILTER_RATED = 'rated';

    public const FILTER_PENDING = 'survey_pending';

    public const FILTER_LOW = 'survey_low';

    /**
     * @return array{key: string, label: string, badge_class: string, score: ?int}
     */
    public static function resolve(object $row, ?CollectionSatisfaction $satisfaction = null): array
    {
        $score = $satisfaction?->score;

        if ($score !== null) {
            return [
                'key' => 'rated',
                'label' => $score.'/5',
                'badge_class' => self::scoreBadgeClass($score),
                'score' => $score,
            ];
        }

        if (! TransactionListStatus::hasHospitalCheckedOut($row)) {
            return [
                'key' => 'na',
                'label' => '—',
                'badge_class' => 'inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-gray-100 text-gray-500',
                'score' => null,
            ];
        }

        return [
            'key' => 'pending',
            'label' => 'รอประเมิน',
            'badge_class' => 'inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-amber-100 text-amber-800',
            'score' => null,
        ];
    }

    public static function scoreBadgeClass(int $score): string
    {
        if ($score >= 4) {
            return 'inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-emerald-100 text-emerald-800';
        }

        if ($score === 3) {
            return 'inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-amber-100 text-amber-800';
        }

        return 'inline-flex px-2 py-0.5 text-xs font-medium rounded-full bg-red-100 text-red-800';
    }

    /**
     * @return array<string, string>
     */
    public static function filterOptions(): array
    {
        return [
            '' => 'ทุกสถานะประเมิน',
            self::FILTER_RATED => 'ประเมินแล้ว',
            self::FILTER_PENDING => 'รอประเมิน (เช็คเอาท์แล้ว)',
            self::FILTER_LOW => 'คะแนนต่ำ (≤2)',
        ];
    }
}
