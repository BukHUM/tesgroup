<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileTransactionEmpService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTransactionEmpOrderTest extends TestCase
{
    public function test_worker_scan_rejected_without_driver(): void
    {
        if (! Schema::hasTable('tb_transaction_emp')) {
            $this->markTestSkipped('tb_transaction_emp not available');
        }

        $service = app(MobileTransactionEmpService::class);
        $result = $service->save([
            'transection_id' => 999999,
            'qrcode' => 'test-worker-qr',
            'dt_group' => 'worker',
        ], 1);

        $this->assertFalse($result['ok'] ?? true);
        $this->assertStringContainsString('คนขับ', (string) ($result['msg'] ?? ''));
    }
}
