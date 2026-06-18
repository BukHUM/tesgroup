<?php

namespace Tests\Unit;

use App\Services\UserWorkRouteTransferService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserWorkRouteTransferServiceTest extends TestCase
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

        DB::table('tb_user_parent_zone')->insert([
            'user_id' => 1,
            'parent_zone_id' => 11,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_export_and_import_by_user_code_and_route_code(): void
    {
        $service = new UserWorkRouteTransferService;
        $payload = $service->exportPayload();

        $this->assertCount(1, $payload['users']);
        $this->assertSame('TESM563', $payload['users'][0]['user_code']);
        $this->assertSame(['สาย 01'], $payload['users'][0]['route_codes']);

        DB::table('tb_user_parent_zone')->delete();
        DB::table('tb_user')->where('id', 1)->delete();

        DB::table('tb_user')->insert([
            'id' => 2,
            'uname' => 'TESM563',
            'user_code' => 'TESM563',
            'full_name' => 'Staging Copy',
            'user_level' => '101',
            'inactive' => 0,
        ]);

        $plan = $service->buildImportPlan($payload);
        $this->assertCount(1, $plan['planned']);
        $this->assertSame(2, $plan['planned'][0]['user_id']);
        $this->assertSame([11], $plan['planned'][0]['to_routes']);

        $stats = $service->applyImportPlan($plan['planned']);
        $this->assertSame(1, $stats['users']);
        $this->assertSame(1, $stats['links']);
        $this->assertSame(
            [11],
            DB::table('tb_user_parent_zone')->where('user_id', 2)->pluck('parent_zone_id')->map(fn ($id) => (int) $id)->all(),
        );
    }

    public function test_export_payload_for_user_ids_filters_results(): void
    {
        DB::table('tb_user')->insert([
            'id' => 3,
            'uname' => 'TESM999',
            'user_code' => 'TESM999',
            'full_name' => 'Other Driver',
            'user_level' => '501',
            'inactive' => 0,
        ]);

        DB::table('tb_user_parent_zone')->insert([
            'user_id' => 3,
            'parent_zone_id' => 12,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new UserWorkRouteTransferService;
        $filtered = $service->exportPayloadForUserIds([1]);
        $all = $service->exportPayload();

        $this->assertCount(1, $filtered['users']);
        $this->assertSame('TESM563', $filtered['users'][0]['user_code']);
        $this->assertCount(2, $all['users']);
    }

    public function test_import_skips_unchanged_routes_when_only_changed(): void
    {
        $service = new UserWorkRouteTransferService;
        $payload = $service->exportPayload();

        $plan = $service->buildImportPlan($payload, onlyChanged: true);

        $this->assertSame([], $plan['planned']);
        $this->assertSame(1, $plan['skipped_same']);
    }
}
