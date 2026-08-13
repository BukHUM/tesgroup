<?php

namespace Tests\Unit;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\ThailandProvince;
use App\Services\RouteEntityAssignmentService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RouteEntityDisplayServiceTest extends TestCase
{
    private RouteEntityAssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->boolean('applies_all_regions')->default(false);
            $table->timestamps();
        });

        Schema::create('tb_factory', function (Blueprint $table) {
            $table->id();
            $table->string('shot_name')->nullable();
            $table->string('factory_code')->nullable();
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

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->string('hospital_code')->nullable();
            $table->string('address')->nullable();
            $table->text('note')->nullable();
            $table->string('zone_id')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_thailand_province', function (Blueprint $table) {
            $table->id();
            $table->string('name_th');
            $table->string('region_code')->nullable();
            $table->json('aliases')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('inactive')->default(false);
            $table->timestamps();
        });

        Schema::create('tb_parent_zone_thailand_province', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_zone_id');
            $table->unsignedBigInteger('thailand_province_id');
            $table->timestamps();
        });

        SchemaCache::reset();
        $this->service = app(RouteEntityAssignmentService::class);
    }

    #[Test]
    public function displayed_factories_include_plants_serving_the_route_region(): void
    {
        [$region, $route05, $route02, $otherRegion] = $this->seedNortheastRoutes();

        $udonPlant = Factory::query()->create([
            'shot_name' => 'ศูนย์บริการอุดรธานี',
            'inactive' => 0,
            'parent_zone_id' => $route02->id,
        ]);
        $udonPlant->regions()->sync([$region->id]);

        $pinnedToRoute = Factory::query()->create([
            'shot_name' => 'โรงในสาย 05',
            'inactive' => 0,
            'parent_zone_id' => $route05->id,
        ]);

        $centralPlant = Factory::query()->create([
            'shot_name' => 'โรงภาคกลาง',
            'inactive' => 0,
            'parent_zone_id' => $otherRegion->id,
        ]);
        $centralPlant->regions()->sync([$otherRegion->id]);

        $ids = $this->service->displayedFactories($route05)->pluck('id')->sort()->values()->all();

        $this->assertSame(
            collect([$udonPlant->id, $pinnedToRoute->id])->sort()->values()->all(),
            $ids
        );
        $this->assertNotContains($centralPlant->id, $ids);
    }

    #[Test]
    public function displayed_hospitals_include_route_assignment_and_province_matches(): void
    {
        [$region, $route05] = $this->seedNortheastRoutes();
        $province = ThailandProvince::query()->create([
            'name_th' => 'อุดรธานี',
            'region_code' => 'NORTHEAST',
            'inactive' => false,
        ]);
        $route05->thailandProvinces()->sync([$province->id]);

        $assigned = Hospital::query()->create([
            'hospital_name' => 'รพ.ในสาย 05',
            'note' => '',
            'address' => '',
            'inactive' => 0,
            'parent_zone_id' => $route05->id,
        ]);
        $inProvince = Hospital::query()->create([
            'hospital_name' => 'คลินิกอุดรธานี',
            'note' => '',
            'address' => 'อุดรธานี',
            'inactive' => 0,
            'parent_zone_id' => $region->id,
        ]);
        $otherProvince = Hospital::query()->create([
            'hospital_name' => 'รพ.นครราชสีมา',
            'note' => '',
            'address' => 'นครราชสีมา',
            'inactive' => 0,
            'parent_zone_id' => $region->id,
        ]);

        $ids = $this->service->displayedHospitals($route05->fresh('thailandProvinces'))
            ->pluck('id')
            ->sort()
            ->values()
            ->all();

        $this->assertSame(
            collect([$assigned->id, $inProvince->id])->sort()->values()->all(),
            $ids
        );
        $this->assertNotContains($otherProvince->id, $ids);
    }

    #[Test]
    public function displayed_hospitals_without_provinces_only_include_direct_route_assignment(): void
    {
        [$region, $route05] = $this->seedNortheastRoutes();

        $assigned = Hospital::query()->create([
            'hospital_name' => 'รพ.ในสาย',
            'inactive' => 0,
            'parent_zone_id' => $route05->id,
        ]);
        Hospital::query()->create([
            'hospital_name' => 'รพ.ภูมิภาค',
            'inactive' => 0,
            'parent_zone_id' => $region->id,
        ]);

        $ids = $this->service->displayedHospitals($route05)->pluck('id')->all();

        $this->assertSame([$assigned->id], $ids);
    }

    /**
     * @return array{0: ParentZone, 1: ParentZone, 2: ParentZone, 3: ParentZone}
     */
    private function seedNortheastRoutes(): array
    {
        $region = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'ภาคตะวันออกเฉียงเหนือ',
            'parent_zone_code' => 'NORTHEAST',
            'applies_all_regions' => false,
            'inactive' => 0,
        ]);
        $route05 = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'อุดรธานี',
            'parent_zone_code' => 'สาย 05',
            'applies_all_regions' => false,
            'inactive' => 0,
        ]);
        $route02 = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_name' => 'นครราชสีมา',
            'parent_zone_code' => 'สาย 02',
            'applies_all_regions' => false,
            'inactive' => 0,
        ]);
        $otherRegion = ParentZone::query()->create([
            'parent_id' => null,
            'parent_zone_name' => 'ภาคกลาง',
            'parent_zone_code' => 'CENTRAL',
            'applies_all_regions' => false,
            'inactive' => 0,
        ]);

        return [$region, $route05, $route02, $otherRegion];
    }
}
