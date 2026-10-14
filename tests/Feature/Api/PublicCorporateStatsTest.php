<?php

namespace Tests\Feature\Api;

use Tests\TestCase;

class PublicCorporateStatsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['public_stats.api_token' => '']);
    }

    public function test_summary_endpoint_returns_data(): void
    {
        $response = $this->getJson('/api/public/corporate-stats/summary');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['key', 'value', 'suffix', 'label', 'hint'],
                ],
            ]);
    }

    public function test_operations_endpoint_returns_data(): void
    {
        $response = $this->getJson('/api/public/corporate-stats/operations');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'refreshSeconds',
                    'updatedAtLabel',
                    'live',
                    'annualHighlights',
                    'charts',
                    'privacyNote',
                ],
            ]);
    }

    public function test_token_required_when_configured(): void
    {
        config(['public_stats.api_token' => 'secret-token']);

        $this->getJson('/api/public/corporate-stats/summary')
            ->assertUnauthorized();

        $this->withToken('secret-token')
            ->getJson('/api/public/corporate-stats/summary')
            ->assertOk();
    }
}
