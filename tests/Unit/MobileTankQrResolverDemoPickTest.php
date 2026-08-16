<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\Mobile\MobileTankQrResolver;
use App\Support\TransactionCollectionMode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobileTankQrResolverDemoPickTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_tank_parent_zone');
        Schema::dropIfExists('tb_tank_qrcde');

        Schema::create('tb_tank_qrcde', function (Blueprint $table) {
            $table->id();
            $table->integer('inactive')->default(0);
            $table->string('qrcode')->nullable();
            $table->string('tank_code')->nullable();
            $table->string('tank_name')->nullable();
            $table->decimal('tank_weight', 10, 2)->default(0);
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_tank_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tank_id');
            $table->unsignedBigInteger('parent_zone_id');
        });
    }

    public function test_pick_active_for_demo_prefers_hospital_bound_tank(): void
    {
        $bagQr = TransactionCollectionMode::BAG_VIRTUAL_QRCODE;
        $marker = 'DEMO-PICK-HOSP-1';

        DB::table('tb_tank_qrcde')->insert([
            'inactive' => 0,
            'qrcode' => $bagQr,
            'tank_code' => $bagQr,
            'tank_name' => 'Bag virtual',
            'tank_weight' => 0,
            'hospital_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_tank_qrcde')->insert([
            'inactive' => 0,
            'qrcode' => $marker,
            'tank_code' => $marker,
            'tank_name' => 'Demo pick hospital',
            'tank_weight' => 12.5,
            'hospital_id' => 4242,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $picked = app(MobileTankQrResolver::class)->pickActiveForDemo(null, 4242);

        $this->assertNotNull($picked);
        $this->assertSame($marker, (string) ($picked->qrcode ?? ''));
        $this->assertNotSame($bagQr, (string) ($picked->qrcode ?? ''));
    }

    public function test_pick_active_for_demo_prefers_user_work_route_tanks(): void
    {
        $routeTank = 'DEMO-ROUTE-TANK';
        $otherTank = 'DEMO-OTHER-TANK';

        $routeTankId = DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => $routeTank,
            'tank_code' => $routeTank,
            'tank_name' => 'Route tank',
            'tank_weight' => 10,
            'hospital_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_tank_qrcde')->insert([
            'inactive' => 0,
            'qrcode' => $otherTank,
            'tank_code' => $otherTank,
            'tank_name' => 'Other tank',
            'tank_weight' => 10,
            'hospital_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_tank_parent_zone')->insert([
            'tank_id' => $routeTankId,
            'parent_zone_id' => 5,
        ]);

        $user = $this->getMockBuilder(User::class)
            ->onlyMethods(['workRouteIds'])
            ->getMock();
        $user->method('workRouteIds')->willReturn([5]);

        $picked = app(MobileTankQrResolver::class)->pickActiveForDemo($user, null);

        $this->assertNotNull($picked);
        $this->assertSame($routeTank, (string) ($picked->qrcode ?? ''));
    }

    public function test_pick_active_for_demo_respects_exclude_ids(): void
    {
        $idA = DB::table('tb_tank_qrcde')->insertGetId([
            'inactive' => 0,
            'qrcode' => 'DEMO-EXCL-A',
            'tank_code' => 'DEMO-EXCL-A',
            'tank_name' => 'A',
            'tank_weight' => 10,
            'hospital_id' => 5151,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_tank_qrcde')->insert([
            'inactive' => 0,
            'qrcode' => 'DEMO-EXCL-B',
            'tank_code' => 'DEMO-EXCL-B',
            'tank_name' => 'B',
            'tank_weight' => 10,
            'hospital_id' => 5151,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $picked = app(MobileTankQrResolver::class)->pickActiveForDemo(
            null,
            5151,
            [$idA],
        );

        $this->assertNotNull($picked);
        $this->assertSame('DEMO-EXCL-B', (string) ($picked->qrcode ?? ''));
    }
}
