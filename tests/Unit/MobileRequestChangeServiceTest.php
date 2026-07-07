<?php

namespace Tests\Unit;

use App\Services\Mobile\MobileAuxiliaryWriteService;
use App\Services\Mobile\MobileRequestChangeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileRequestChangeServiceTest extends TestCase
{
    public function test_list_destination_names_returns_legacy_shape(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            $this->markTestSkipped('tb_hospital not available in test database');
        }

        $rows = app(MobileRequestChangeService::class)->listDestinationNames();

        $this->assertIsArray($rows);
        if ($rows === []) {
            return;
        }

        $this->assertArrayHasKey('id', $rows[0]);
        $this->assertArrayHasKey('name', $rows[0]);
        $this->assertArrayHasKey('type', $rows[0]);
        $this->assertContains($rows[0]['type'], ['car', 'hos', 'fac', 'zon']);
    }

    public function test_list_destination_names_filters_by_search_term(): void
    {
        if (! Schema::hasTable('tb_hospital')) {
            $this->markTestSkipped('tb_hospital not available in test database');
        }

        $all = app(MobileRequestChangeService::class)->listDestinationNames();
        if ($all === []) {
            $this->markTestSkipped('no destination rows in test database');
        }

        $needle = mb_substr($all[0]['name'], 0, 3);
        if ($needle === '') {
            $this->markTestSkipped('destination name too short for filter test');
        }

        $filtered = app(MobileRequestChangeService::class)->listDestinationNames($needle);

        $this->assertNotSame([], $filtered);
        foreach ($filtered as $row) {
            $this->assertStringContainsStringIgnoringCase($needle, $row['name']);
        }
    }

    public function test_save_request_change_rejects_unknown_qrcode(): void
    {
        if (! Schema::hasTable('tb_request_change')) {
            $this->markTestSkipped('tb_request_change not available in test database');
        }

        $result = app(MobileAuxiliaryWriteService::class)->saveRequestChange([
            'data_id' => '1',
            'data_type' => 'hos',
            'data_name' => 'รพ. ทดสอบ',
            'qrcode' => 'definitely-not-a-valid-tank-qr',
            'inactive' => 0,
        ], 1, 1);

        $this->assertFalse($result['ok']);
        $this->assertSame('ไม่พบถัง #definitely-not-a-valid-tank-qr', $result['msg'] ?? null);
    }

    public function test_save_request_change_persists_data_name(): void
    {
        if (! Schema::hasTable('tb_request_change') || ! Schema::hasTable('tb_tank_qrcde')) {
            $this->markTestSkipped('request change tables not available in test database');
        }

        $tank = DB::table('tb_tank_qrcde')->where('inactive', 0)->first(['id', 'qrcode']);
        if ($tank === null) {
            $this->markTestSkipped('no active tank qrcode in test database');
        }

        $result = app(MobileAuxiliaryWriteService::class)->saveRequestChange([
            'data_id' => '1',
            'data_type' => 'hos',
            'data_name' => 'รพ. ทดสอบคำขอ',
            'qrcode' => (string) $tank->qrcode,
            'inactive' => 0,
        ], 999001, 999001);

        $this->assertTrue($result['ok'] ?? false);

        $row = DB::table('tb_request_change')->where('id', $result['id'])->first();
        $this->assertNotNull($row);
        $this->assertSame('รพ. ทดสอบคำขอ', $row->data_name);

        DB::table('tb_request_change')->where('id', $result['id'])->delete();
    }
}
