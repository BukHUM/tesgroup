<?php

namespace Tests\Unit;

use App\Imports\UsersExcelImport;
use App\Services\UserWorkRouteTransferService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class UsersExcelImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('full_name')->nullable();
            $table->string('user_level', 5)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        DB::table('tb_parent_zone')->insert([
            ['id' => 10, 'parent_id' => null, 'parent_zone_code' => 'BKK', 'parent_zone_name' => 'กรุงเทพ', 'inactive' => 0],
            ['id' => 11, 'parent_id' => 10, 'parent_zone_code' => 'สาย 01', 'parent_zone_name' => 'สาย 01', 'inactive' => 0],
            ['id' => 12, 'parent_id' => 10, 'parent_zone_code' => 'สาย 02', 'parent_zone_name' => 'สาย 02', 'inactive' => 0],
        ]);

        DB::table('tb_user')->insert([
            'id' => 1,
            'uname' => 'TESM563',
            'user_code' => 'TESM563',
            'full_name' => 'Test Driver',
            'user_level' => '101',
            'inactive' => 0,
        ]);
    }

    public function test_parse_excel_payload_and_import_work_routes(): void
    {
        $path = $this->writeSampleExcel([
            ['TESM563', 'สาย 02'],
        ]);

        $payload = (new UsersExcelImport)->parsePayloadFromPath($path);

        $this->assertCount(1, $payload['users']);
        $this->assertSame('TESM563', $payload['users'][0]['user_code']);
        $this->assertSame(['สาย 02'], $payload['users'][0]['route_codes']);

        $service = new UserWorkRouteTransferService;
        $plan = $service->buildImportPlan($payload, onlyChanged: true);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame([12], $plan['planned'][0]['to_routes']);

        $stats = $service->applyImportPlan($plan['planned']);
        $this->assertSame(1, $stats['users']);
        $this->assertSame(1, $stats['links']);
    }

    public function test_import_skips_unchanged_routes_from_excel(): void
    {
        DB::table('tb_user_parent_zone')->insert([
            'user_id' => 1,
            'parent_zone_id' => 11,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $path = $this->writeSampleExcel([
            ['TESM563', 'สาย 01'],
        ]);

        $payload = (new UsersExcelImport)->parsePayloadFromPath($path);
        $plan = (new UserWorkRouteTransferService)->buildImportPlan($payload, onlyChanged: true);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_same']);
    }

    public function test_import_matches_user_without_user_code_via_uname_column(): void
    {
        DB::table('tb_user')->insert([
            'id' => 2,
            'uname' => 'EPM035',
            'user_code' => null,
            'full_name' => 'No User Code',
            'user_level' => '101',
            'inactive' => 0,
        ]);

        $path = $this->writeLegacyExportExcel([
            ['', 'epm035', 'สาย 01, สาย 02'],
        ]);

        $payload = (new UsersExcelImport)->parsePayloadFromPath($path);
        $plan = (new UserWorkRouteTransferService)->buildImportPlan($payload, onlyChanged: true);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(2, $plan['planned'][0]['user_id']);
        $this->assertSame([11, 12], $plan['planned'][0]['to_routes']);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $rows
     */
    private function writeSampleExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ลำดับ', 'ID', 'รหัสพนักงาน', 'ชื่อผู้ใช้', 'ชื่อ-นามสกุล', 'อีเมล', 'เบอร์โทร', 'แผนก/ตำแหน่ง', 'สายงานที่ดูแล', 'บทบาท', 'สถานะ', 'อัปเดตล่าสุด', 'หมายเหตุ'],
        ]);

        $row = 2;
        foreach ($rows as [$userCode, $routes]) {
            $sheet->fromArray([
                [$row - 1, 1, $userCode, $userCode, 'Test', '', '', '', $routes, '', '', '', ''],
            ], null, 'A'.$row);
            $row++;
        }

        $path = tempnam(sys_get_temp_dir(), 'users-import-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    /**
     * จำลองไฟล์ส่งออกเก่าที่ไม่มี user_code แต่มี uname ในคอลัมน์ชื่อผู้ใช้
     *
     * @param  list<array{0: string, 1: string, 2: string}>  $rows
     */
    private function writeLegacyExportExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ลำดับ', 'ID', 'รหัสพนักงาน', 'ชื่อผู้ใช้', 'ชื่อ-นามสกุล', 'อีเมล', 'เบอร์โทร', 'แผนก/ตำแหน่ง', 'สายงานที่ดูแล', 'บทบาท', 'สถานะ', 'อัปเดตล่าสุด', 'หมายเหตุ'],
        ]);

        $row = 2;
        foreach ($rows as [$userCode, $uname, $routes]) {
            $sheet->fromArray([
                [$row - 1, 1, $userCode, $uname, 'Test', '', '', '', $routes, '', '', '', ''],
            ], null, 'A'.$row);
            $row++;
        }

        $path = tempnam(sys_get_temp_dir(), 'users-import-legacy-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
