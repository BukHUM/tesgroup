<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\HospitalFactoryMappingService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalFactoryMappingServiceTest extends TestCase
{
    #[Test]
    public function primary_source_labels_are_thai(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame('ตั้งค่าในโรงพยาบาล', $service->primarySourceLabel('hospital_default'));
        $this->assertSame('สัญญา', $service->primarySourceLabel('contract'));
        $this->assertSame('แผนขนส่ง', $service->primarySourceLabel('plan'));
        $this->assertSame('ประวัติรายการล่าสุด', $service->primarySourceLabel('transaction'));
        $this->assertSame('สายงาน/ภูมิภาค', $service->primarySourceLabel('route'));
        $this->assertSame('ไม่ระบุ', $service->primarySourceLabel('none'));
    }

    #[Test]
    public function export_headers_have_twelve_columns(): void
    {
        $headers = app(HospitalFactoryMappingService::class)->exportHeaders();

        $this->assertCount(12, $headers);
        $this->assertSame('โรงกำจัด (สัญญา)', $headers[5]);
    }

    #[Test]
    public function format_factory_list_returns_dash_when_empty(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame('—', $service->formatFactoryList([], collect()));
        $this->assertSame([], $service->factoryLabels([], collect()));
    }

    #[Test]
    public function primary_display_by_hospitals_returns_empty_for_empty_collection(): void
    {
        $service = app(HospitalFactoryMappingService::class);

        $this->assertSame([], $service->primaryDisplayByHospitals(collect()));
    }

    #[Test]
    public function primary_display_by_hospitals_does_not_reload_all_routes_per_row(): void
    {
        Schema::dropIfExists('tb_factory_parent_zone');
        Schema::dropIfExists('tb_factory');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_parent_zone');

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->string('parent_zone_code')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedBigInteger('default_factory_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('factory_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });

        SchemaCache::reset();

        $regionId = ParentZone::query()->insertGetId([
            'parent_id' => null,
            'applies_all_regions' => false,
            'parent_zone_code' => 'NE',
            'parent_zone_name' => 'ภาคตะวันออกเฉียงเหนือ',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $routeId = ParentZone::query()->insertGetId([
            'parent_id' => $regionId,
            'applies_all_regions' => false,
            'parent_zone_code' => 'สาย 05',
            'parent_zone_name' => 'อุดรธานี',
            'inactive' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Hospital::query()->create([
                'hospital_name' => 'โรงพยาบาลทดสอบ '.$i,
                'parent_zone_id' => $routeId,
                'inactive' => 0,
            ]);
        }

        $hospitals = Hospital::query()
            ->with('parentZone.parentZone')
            ->orderBy('id')
            ->get();

        $routeListQueries = 0;
        DB::listen(function ($query) use (&$routeListQueries): void {
            $sql = strtolower(preg_replace('/\s+/', ' ', $query->sql) ?? '');
            if (preg_match('/from [`"]?tb_parent_zone[`"]?/i', $sql) === 1
                && str_contains($sql, 'parent_id')
                && str_contains($sql, 'applies_all_regions')) {
                $routeListQueries++;
            }
        });

        $display = app(HospitalFactoryMappingService::class)->primaryDisplayByHospitals($hospitals);

        $this->assertCount(5, $display);
        $this->assertSame(0, $routeListQueries);
    }
}
