<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Services\CollectionSurveyService;
use Tests\TestCase;

class CollectionSurveyServiceTest extends TestCase
{
    public function test_prepare_survey_token_sets_fields_on_model(): void
    {
        $transaction = new Transaction;
        $transaction->forceFill([
            'inactive' => 0,
            'hospital_checked_out_at' => now(),
            'survey_token' => null,
        ]);

        $service = $this->app->make(CollectionSurveyService::class);
        $token = $service->prepareSurveyToken($transaction);

        $this->assertNotSame('', $token);
        $this->assertSame($token, $transaction->survey_token);
        $this->assertNotNull($transaction->survey_expires_at);
    }
}
