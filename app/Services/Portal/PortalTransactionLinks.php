<?php

namespace App\Services\Portal;

use App\Models\Transaction;
use App\Services\CollectionSurveyService;
use App\Services\DriverTrackService;

class PortalTransactionLinks
{
    public function __construct(
        private readonly DriverTrackService $track,
        private readonly CollectionSurveyService $survey,
    ) {}

    /**
     * @return array{track: ?array{url: string, label: string}, survey: ?array{url: string, label: string, submitted: bool}}
     */
    public function for(Transaction $transaction): array
    {
        $track = null;
        if ($transaction->track_token && $this->track->isActive($transaction)) {
            $track = [
                'url' => url('/track/'.$transaction->track_token),
                'label' => 'ติดตามรถขณะเดินทาง',
            ];
        }

        $survey = null;
        if ($transaction->survey_token) {
            $submitted = $this->survey->hasSubmitted($transaction);
            $canSubmit = $this->survey->canSubmit($transaction);
            if ($submitted || $canSubmit) {
                $survey = [
                    'url' => url('/survey/'.$transaction->survey_token),
                    'label' => $submitted ? 'ดูผลการประเมิน' : 'ประเมินบริการ',
                    'submitted' => $submitted,
                ];
            }
        }

        return [
            'track' => $track,
            'survey' => $survey,
        ];
    }
}
