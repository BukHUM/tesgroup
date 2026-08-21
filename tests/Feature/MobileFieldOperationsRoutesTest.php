<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MobileFieldOperationsRoutesTest extends TestCase
{
    public function test_collection_photo_routes_exist(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();

        $this->assertContains('api/mobile/transaction/{transactionId}/photos', $uris);
        $this->assertContains('api/mobile/transaction/{transactionId}/customer-confirm', $uris);
        $this->assertContains('api/mobile/transaction/{transactionId}/customer-confirm/verify-pin-for-signature', $uris);
        $this->assertContains('api/checkin/checkout', $uris);
    }

    public function test_debug_routes_removed(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();

        $this->assertNotContains('api/test-user/{uname}', $uris);
        $this->assertNotContains('api/test-password', $uris);
        $this->assertNotContains('api/transactions/test', $uris);
    }
}
