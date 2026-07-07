<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use App\Support\TransactionShowParentZoneHydrator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransactionShowParentZoneHydratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['tb_transaction', 'tb_hospital', 'tb_parent_zone'] as $table) {
            Schema::dropIfExists($table);
        }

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
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->date('doc_date')->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->timestamps();
        });
    }

    public function test_hydrate_uses_one_query_per_zone_level_when_ids_overlap(): void
    {
        $region = ParentZone::query()->create([
            'parent_zone_code' => 'NORTH',
            'parent_zone_name' => 'ภาคเหนือ',
            'inactive' => 0,
        ]);

        $route = ParentZone::query()->create([
            'parent_id' => $region->id,
            'parent_zone_code' => '01',
            'parent_zone_name' => 'สาย 01',
            'inactive' => 0,
        ]);

        $hospital = Hospital::query()->create([
            'hospital_name' => 'รพ.ทดสอบ',
            'parent_zone_id' => $route->id,
            'inactive' => 0,
        ]);

        $transaction = Transaction::withoutEvents(function () use ($hospital, $route) {
            return Transaction::query()->create([
                'inactive' => 0,
                'doc_date' => '2026-07-07',
                'hospital_id' => $hospital->id,
                'route_parent_zone_id' => $route->id,
            ]);
        });

        $transaction->setRelation('hospital', $hospital);

        $zoneQueries = 0;
        DB::listen(function ($query) use (&$zoneQueries): void {
            if (preg_match('/from [`"]?tb_parent_zone[`"]?/i', $query->sql) === 1) {
                $zoneQueries++;
            }
        });

        TransactionShowParentZoneHydrator::hydrate($transaction);

        $this->assertSame(2, $zoneQueries);
        $this->assertTrue($transaction->relationLoaded('routeParentZone'));
        $this->assertTrue($transaction->hospital->relationLoaded('parentZone'));
        $this->assertTrue($transaction->routeParentZone->relationLoaded('parentZone'));
        $this->assertSame(
            $transaction->routeParentZone->parentZone?->id,
            $transaction->hospital->parentZone?->parentZone?->id,
        );
    }
}
