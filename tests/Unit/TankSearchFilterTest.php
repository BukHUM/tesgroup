<?php

namespace Tests\Unit;

use App\Http\Controllers\TankController;
use App\Models\TankOption;
use App\Models\TankQrcode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Regression: search must not query dropped legacy columns material/color
 * (phase7_drop_legacy_columns) — use materialOption / colorOption instead.
 */
class TankSearchFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_qrcde');
        Schema::dropIfExists('tb_tank_option');
        Schema::dropIfExists('tb_hospital');
        Schema::dropIfExists('tb_parent_zone');

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_name')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name')->nullable();
            $table->unsignedBigInteger('parent_zone_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_option', function (Blueprint $table) {
            $table->id();
            $table->string('option_type', 20);
            $table->string('name', 100);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        // Post-phase7 schema: no material/color string columns
        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->string('tank_code', 50);
            $table->string('tank_name', 255)->nullable();
            $table->string('qrcode', 50)->nullable();
            $table->unsignedBigInteger('material_option_id')->nullable();
            $table->unsignedBigInteger('color_option_id')->nullable();
            $table->string('note', 255)->nullable();
            $table->string('location_note', 255)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
    }

    #[Test]
    public function search_by_tank_code_works_without_legacy_material_column(): void
    {
        $now = now();

        DB::table('tb_tank_qrcde')->insert([
            'id' => 1,
            'tank_code' => 'Center68-12-0083',
            'tank_name' => 'ถังทดสอบ',
            'qrcode' => 'QR-0083',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $ids = $this->searchTankIds('0083');

        $this->assertSame([1], $ids);
    }

    #[Test]
    public function search_by_material_option_name(): void
    {
        $now = now();

        $materialId = DB::table('tb_tank_option')->insertGetId([
            'option_type' => TankOption::TYPE_MATERIAL,
            'name' => 'พลาสติก',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            [
                'id' => 1,
                'tank_code' => 'T-001',
                'tank_name' => 'ถัง A',
                'material_option_id' => $materialId,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'tank_code' => 'T-002',
                'tank_name' => 'ถัง B',
                'material_option_id' => null,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $ids = $this->searchTankIds('พลาสติก');

        $this->assertSame([1], $ids);
    }

    #[Test]
    public function search_by_color_option_name(): void
    {
        $now = now();

        $colorId = DB::table('tb_tank_option')->insertGetId([
            'option_type' => TankOption::TYPE_COLOR,
            'name' => 'แดง',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('tb_tank_qrcde')->insert([
            'id' => 1,
            'tank_code' => 'T-RED',
            'tank_name' => 'ถังแดง',
            'color_option_id' => $colorId,
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $ids = $this->searchTankIds('แดง');

        $this->assertSame([1], $ids);
    }

    #[Test]
    public function search_result_item_does_not_require_material_or_color(): void
    {
        $now = now();

        DB::table('tb_tank_qrcde')->insert([
            'id' => 10,
            'tank_code' => 'T-EMPTY',
            'tank_name' => 'ถังไม่มีวัสดุสี',
            'inactive' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $tank = TankQrcode::query()->findOrFail(10);
        $controller = app(TankController::class);
        $method = new ReflectionMethod(TankController::class, 'tankSearchResultItem');
        $method->setAccessible(true);

        $item = $method->invoke($controller, $tank, 'T-EMPTY');

        $this->assertSame('tank', $item['type']);
        $this->assertSame(10, $item['id']);
        $this->assertStringContainsString('T-EMPTY', strip_tags((string) $item['title']));
    }

    /**
     * @return list<int>
     */
    private function searchTankIds(string $search): array
    {
        $controller = app(TankController::class);
        $method = new ReflectionMethod(TankController::class, 'applyTankSearchFilter');
        $method->setAccessible(true);

        /** @var Builder $query */
        $query = TankQrcode::query();
        $method->invoke($controller, $query, $search);

        return $query->orderBy('id')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
