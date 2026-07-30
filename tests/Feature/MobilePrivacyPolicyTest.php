<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobilePrivacyPolicyTest extends TestCase
{
    public function test_mobile_privacy_page_is_public_and_shows_policy(): void
    {
        $response = $this->get('/mobile/privacy');

        $response->assertOk();
        $response->assertSee('นโยบายความเป็นส่วนตัว', false);
        $response->assertSee('TES - WTMS', false);
        $response->assertSee('บริษัท ไทยเอ็นไวรอนเม้นท์ ซีสเท็มส์ จำกัด', false);
        $response->assertSee((string) config('mobile.privacy.version'), false);
    }

    public function test_mobile_privacy_page_shows_contact_email_when_configured(): void
    {
        config(['mobile.privacy.contact_email' => 'privacy@example.test']);

        $response = $this->get('/mobile/privacy');

        $response->assertOk();
        $response->assertSee('privacy@example.test', false);
    }
}
