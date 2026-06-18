<?php

namespace Tests\Unit;

use App\Imports\CarsExcelImport;
use App\Models\Car;
use App\Services\CarWorkRouteTransferService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CarsExcelImportTest extends TestCase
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

        Schema::create('tb_car', function (Blueprint $table) {
            $table->id();
            $table->string('car_no');
            $table->unsignedTinyInteger('inactive')->default(0);
        });

        Schema::create('tb_car_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        DB::table('tb_parent_zone')->insert([
            ['id' => 10, 'parent_id' => null, 'parent_zone_code' => 'BKK', 'parent_zone_name' => 'กรุงเทพ', 'inactive' => 0],
            ['id' => 11, 'parent_id' => 10, 'parent_zone_code' => 'สาย 01', 'parent_zone_name' => 'สาย 01', 'inactive' => 0],
            ['id' => 12, 'parent_id' => 10, 'parent_zone_code' => 'สาย 02', 'parent_zone_name' => 'สาย 02', 'inactive' => 0],
        ]);

        DB::table('tb_car')->insert([
            ['id' => 42, 'car_no' => '84-3120', 'inactive' => 0],
            ['id' => 99, 'car_no' => Car::SENTINEL_CAR_NO, 'inactive' => 1],
        ]);
    }

    public function test_parse_excel_and_import_car_work_routes_by_car_no(): void
    {
        $path = $this->writeSampleExcel([
            [42, '84-3120', 'สาย 02', '03-0000042', 'ใช้งาน'],
        ]);

        $payload = (new CarsExcelImport)->parsePayloadFromPath($path);

        $this->assertCount(1, $payload['cars']);
        $this->assertSame('84-3120', $payload['cars'][0]['car_no']);
        $this->assertSame(['สาย 02'], $payload['cars'][0]['route_codes']);

        $service = new CarWorkRouteTransferService;
        $plan = $service->buildImportPlan($payload, onlyChanged: true);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame(42, $plan['planned'][0]['car_id']);
        $this->assertSame([12], $plan['planned'][0]['to_routes']);

        $stats = $service->applyImportPlan($plan['planned']);
        $this->assertSame(1, $stats['cars']);
        $this->assertSame(1, $stats['links']);
        $this->assertSame(
            [12],
            DB::table('tb_car_parent_zone')->where('car_id', 42)->pluck('parent_zone_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_skips_when_routes_already_match(): void
    {
        DB::table('tb_car_parent_zone')->insert([
            'car_id' => 42,
            'parent_zone_id' => 11,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $path = $this->writeSampleExcel([
            [42, '84-3120', 'สาย 01', '', 'ใช้งาน'],
        ]);

        $payload = (new CarsExcelImport)->parsePayloadFromPath($path);
        $plan = (new CarWorkRouteTransferService)->buildImportPlan($payload, onlyChanged: true);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_same']);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function writeSampleExcel(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['ลำดับ', 'ID', 'ป้ายทะเบียน', 'สายงาน', 'QR Code', 'สถานะ'],
        ]);

        $row = 2;
        foreach ($rows as $data) {
            $sheet->fromArray([array_merge([$row - 1], $data)], null, 'A'.$row);
            $row++;
        }

        $path = tempnam(sys_get_temp_dir(), 'cars_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
