<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileAuxiliaryWriteService;
use App\Services\Mobile\MobileTankForChangeService;
use App\Services\Mobile\MobileTankNoScanService;
use App\Services\Mobile\MobileTankQrResolver;
use App\Services\Mobile\MobileTransactionDtlWriteService;
use App\Services\Mobile\MobileTransactionEmpEnvelopeCache;
use App\Services\Mobile\MobileTransactionEmpService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileLegacyApiServicesTest extends TestCase
{
    public function test_dtl_save_requires_transaction_and_qrcode(): void
    {
        $result = app(MobileTransactionDtlWriteService::class)->save([], 1);

        $this->assertFalse($result['ok']);
    }

    public function test_dtl_list_rows_does_not_reference_dropped_qrcode_column(): void
    {
        if (! Schema::hasTable('tb_transaction_dtl')) {
            $this->markTestSkipped('tb_transaction_dtl not available in test database');
        }

        $rows = app(MobileTransactionDtlWriteService::class)->listRows(999999999);

        $this->assertIsArray($rows);
        $this->assertSame([], $rows);
    }

    public function test_dtl_list_meta_includes_legacy_envelope_keys(): void
    {
        $meta = app(MobileTransactionDtlWriteService::class)->listMeta(
            999999999,
            app(MobileTankNoScanService::class),
        );

        $this->assertSame('Y', $meta['tn_tankcar']);
        $this->assertSame(0, $meta['sign']);
        $this->assertIsArray($meta['tank_hos']);
        $this->assertIsArray($meta['tank_car']);
        $this->assertArrayHasKey('qrcode_can_over', $meta);
    }

    public function test_emp_save_requires_fields(): void
    {
        $result = app(MobileTransactionEmpService::class)->save([
            'transection_id' => 0,
            'qrcode' => '',
            'dt_group' => '',
        ], 1);

        $this->assertFalse($result['ok']);
    }

    public function test_emp_save_rejects_unknown_qrcode_without_uname_fallback(): void
    {
        if (! Schema::hasTable('tb_transaction_emp')) {
            $this->markTestSkipped('tb_transaction_emp not available in test database');
        }

        $result = app(MobileTransactionEmpService::class)->save([
            'transection_id' => 1,
            'qrcode' => 'definitely-not-a-valid-employee-qr-code',
            'dt_group' => 'driver',
        ], 1);

        $this->assertFalse($result['ok']);
        $this->assertSame('ไม่พบคิวอาร์โค้ดในระบบ', $result['msg'] ?? null);
    }

    public function test_tank_resolver_empty_qrcode_returns_null(): void
    {
        $this->assertNull(app(MobileTankQrResolver::class)->findActiveByQrcode('   '));
    }

    public function test_auxiliary_local_storage_interface_exists(): void
    {
        $this->assertInstanceOf(MobileAuxiliaryWriteService::class, app(MobileAuxiliaryWriteService::class));
    }

    public function test_tank_for_change_returns_legacy_envelope_shape(): void
    {
        $payload = app(MobileTankForChangeService::class)->build([
            'group1' => 'fac',
            'gid1' => 0,
            'group2' => 'car',
            'gid2' => 0,
        ]);

        $this->assertArrayHasKey('group1', $payload);
        $this->assertArrayHasKey('group2', $payload);
        $this->assertArrayHasKey('qty_scan', $payload);
        $this->assertIsArray($payload['group1']);
        $this->assertIsArray($payload['group2']);
    }

    public function test_emp_envelope_cache_remembers_by_transaction_id(): void
    {
        Cache::flush();
        $cache = app(MobileTransactionEmpEnvelopeCache::class);
        $calls = 0;
        $builder = static function () use (&$calls) {
            $calls++;

            return ['data' => [], 'dt_group' => 'tes'];
        };

        $cache->remember(99, $builder);
        $cache->remember(99, $builder);

        $this->assertSame(1, $calls);
    }
}
