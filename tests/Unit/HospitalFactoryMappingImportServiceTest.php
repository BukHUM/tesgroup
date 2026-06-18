<?php

namespace Tests\Unit;

use App\Models\Factory;
use App\Models\Hospital;
use App\Services\HospitalFactoryMappingImportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalFactoryMappingImportServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name');
            $table->unsignedBigInteger('default_factory_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('full_name')->nullable();
            $table->string('shot_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    #[Test]
    public function it_builds_plan_for_changed_default_factory(): void
    {
        $factory = Factory::query()->create([
            'full_name' => 'โรงกำจัด A',
            'inactive' => 0,
        ]);
        Hospital::query()->create([
            'hospital_name' => 'รพ. ทดสอบ',
            'default_factory_id' => null,
            'inactive' => 0,
        ]);

        $plan = app(HospitalFactoryMappingImportService::class)->buildImportPlan([
            ['hospital_id' => 1, 'factory_label' => 'โรงกำจัด A'],
        ]);

        $this->assertCount(1, $plan['planned']);
        $this->assertSame((int) $factory->id, $plan['planned'][0]['to_factory_id']);
    }

    #[Test]
    public function it_skips_when_factory_already_matches(): void
    {
        $factory = Factory::query()->create([
            'full_name' => 'โรงกำจัด A',
            'inactive' => 0,
        ]);
        Hospital::query()->create([
            'hospital_name' => 'รพ. ทดสอบ',
            'default_factory_id' => $factory->id,
            'inactive' => 0,
        ]);

        $plan = app(HospitalFactoryMappingImportService::class)->buildImportPlan([
            ['hospital_id' => 1, 'factory_label' => 'โรงกำจัด A'],
        ]);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_same']);
    }
}
