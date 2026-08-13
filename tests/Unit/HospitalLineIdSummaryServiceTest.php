<?php

namespace Tests\Unit;

use App\Services\HospitalLineIdSummaryService;
use App\Support\SchemaCache;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HospitalLineIdSummaryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('tb_hospital_line_recipient');
        Schema::dropIfExists('tb_hospital_portal_access');
        Schema::dropIfExists('tb_line_pending_link');
        Schema::dropIfExists('tb_hospital');

        Schema::create('tb_hospital', function (Blueprint $table) {
            $table->id();
            $table->string('hospital_name');
            $table->string('hospital_code')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });
        Schema::create('tb_hospital_line_recipient', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('line_user_id', 64);
            $table->string('display_name', 120)->nullable();
            $table->string('line_picture_url', 500)->nullable();
            $table->string('role', 20)->default('primary');
            $table->boolean('is_active')->default(true);
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_hospital_portal_access', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('auth_type', 16);
            $table->string('line_user_id', 64)->nullable();
            $table->string('display_name', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('granted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('tb_line_pending_link', function (Blueprint $table) {
            $table->id();
            $table->string('line_user_id', 64);
            $table->string('display_name', 120)->nullable();
            $table->string('line_picture_url', 500)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        SchemaCache::reset();
    }

    public function test_groups_line_id_with_linked_hospitals(): void
    {
        DB::table('tb_hospital')->insert([
            ['id' => 1, 'hospital_name' => 'รพ. ก', 'hospital_code' => 'H001', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'hospital_name' => 'รพ. ข', 'hospital_code' => 'H002', 'inactive' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('tb_hospital_line_recipient')->insert([
            'hospital_id' => 1,
            'line_user_id' => 'Uaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'display_name' => 'คุณสมชาย',
            'role' => 'primary',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_hospital_portal_access')->insert([
            'hospital_id' => 2,
            'auth_type' => 'line',
            'line_user_id' => 'Uaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa',
            'display_name' => 'คุณสมชาย',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('tb_line_pending_link')->insert([
            'line_user_id' => 'Ubbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb',
            'display_name' => 'รอผูก',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = app(HospitalLineIdSummaryService::class)->summarize(null, null, 'all');

        $this->assertSame(2, $summary['stats']['total']);
        $this->assertSame(1, $summary['stats']['linked']);
        $this->assertSame(1, $summary['stats']['pending']);

        $linked = $summary['rows']->firstWhere('line_user_id', 'Uaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa');
        $this->assertNotNull($linked);
        $this->assertFalse($linked['is_pending']);
        $this->assertCount(2, $linked['hospitals']);
        $this->assertSame('รพ. ก', $linked['hospitals'][0]['name']);
        $this->assertSame('รพ. ข', $linked['hospitals'][1]['name']);
    }

    public function test_default_status_hides_pending(): void
    {
        DB::table('tb_line_pending_link')->insert([
            'line_user_id' => 'Ucccccccccccccccccccccccccccccccc',
            'display_name' => 'รอผูก',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $summary = app(HospitalLineIdSummaryService::class)->summarize(null, null, 'linked');

        $this->assertSame(0, $summary['rows']->count());
        $this->assertSame(1, $summary['stats']['pending']);
    }
}
