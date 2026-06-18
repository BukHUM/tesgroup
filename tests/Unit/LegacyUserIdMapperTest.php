<?php

namespace Tests\Unit;

use App\Support\LegacyUserIdMapper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyUserIdMapperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropAllTables();

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 20)->nullable();
            $table->string('old_uid', 5)->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
        });
    }

    public function test_resolves_legacy_csv_id_to_current_user_by_user_code(): void
    {
        DB::table('tb_user')->insert([
            'id' => 9001,
            'uname' => 'TESM563',
            'user_code' => 'TESM563',
            'inactive' => 0,
        ]);

        $csv = tempnam(sys_get_temp_dir(), 'tb_user_');
        file_put_contents($csv, implode("\n", [
            '"id","uname","user_code","old_uid"',
            '94,tesm155,TESM563,"0095"',
        ]));

        $mapper = new LegacyUserIdMapper;
        $mapper->warm($csv);
        unlink($csv);

        $this->assertSame(9001, $mapper->resolve(94));
        $this->assertSame(9001, $mapper->resolve(9001));
        $this->assertNull($mapper->resolve(9999));
    }

    public function test_prefers_active_user_for_duplicate_user_code(): void
    {
        DB::table('tb_user')->insert([
            ['id' => 1, 'uname' => 'OLD', 'user_code' => 'TESM100', 'inactive' => 1],
            ['id' => 2, 'uname' => 'NEW', 'user_code' => 'TESM100', 'inactive' => 0],
        ]);

        $mapper = new LegacyUserIdMapper;
        $mapper->warm();

        $this->assertSame(2, $mapper->resolve(2));
    }
}
