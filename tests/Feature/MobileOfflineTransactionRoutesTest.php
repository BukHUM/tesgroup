<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MobileOfflineTransactionRoutesTest extends TestCase
{
    public function test_offline_transaction_routes_exist(): void
    {
        $uris = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();

        $this->assertContains('api/mobile/offline-transactions', $uris);
        $this->assertContains('api/mobile/offline-transactions/{clientTxnId}/weights', $uris);
        $this->assertContains('api/mobile/offline-transactions/{clientTxnId}/photos', $uris);
        $this->assertContains('api/mobile/offline-transactions/{clientTxnId}/signatures', $uris);
    }
}
