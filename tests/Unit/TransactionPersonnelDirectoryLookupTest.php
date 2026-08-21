<?php

namespace Tests\Unit;

use App\Http\Controllers\TransactionController;
use App\Models\Department;
use App\Models\ParentZone;
use App\Models\User;
use App\Services\TransactionPerformanceService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TransactionPersonnelDirectoryLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
    }

    #[Test]
    public function personnel_directory_filters_by_work_route(): void
    {
        $routeA = ParentZone::query()->create([
            'parent_zone_name' => 'สาย A',
            'parent_zone_code' => 'A',
            'parent_id' => 1,
            'inactive' => 0,
        ]);
        $routeB = ParentZone::query()->create([
            'parent_zone_name' => 'สาย B',
            'parent_zone_code' => 'B',
            'parent_id' => 1,
            'inactive' => 0,
        ]);

        Department::query()->create([
            'dep_id' => '101',
            'dep_name' => 'พนักงานเก็บขน',
            'inactive' => 0,
        ]);

        $onRoute = User::query()->create([
            'uname' => 'COLLECTOR_A',
            'user_code' => 'COLLECTOR_A',
            'full_name' => 'นายเก็บขน คนที่หนึ่ง',
            'password' => Hash::make('secret12'),
            'user_level' => '101',
            'inactive' => 0,
        ]);
        $onRoute->departments()->sync(['101']);
        $onRoute->workRoutes()->sync([$routeA->id]);

        $otherRoute = User::query()->create([
            'uname' => 'COLLECTOR_B',
            'user_code' => 'COLLECTOR_B',
            'full_name' => 'นายเก็บขน คนที่สอง',
            'password' => Hash::make('secret12'),
            'user_level' => '101',
            'inactive' => 0,
        ]);
        $otherRoute->departments()->sync(['101']);
        $otherRoute->workRoutes()->sync([$routeB->id]);

        $controller = new TransactionController(app(TransactionPerformanceService::class));
        $response = $controller->personnelDirectoryLookup(Request::create('/', 'GET', [
            'route_parent_zone_id' => $routeA->id,
        ]));

        $payload = $response->getData(true);
        $ids = collect($payload['users'])->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertContains((int) $onRoute->id, $ids);
        $this->assertNotContains((int) $otherRoute->id, $ids);

        $row = collect($payload['users'])->firstWhere('id', $onRoute->id);
        $this->assertContains('101', $row['department_ids']);
        $this->assertContains((int) $routeA->id, $row['work_route_ids']);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_user_parent_zone');
        Schema::dropIfExists('tb_user_department');
        Schema::dropIfExists('tb_parent_zone');
        Schema::dropIfExists('tb_department');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code')->nullable();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('user_level')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_department', function (Blueprint $table) {
            $table->id();
            $table->string('dep_id', 8);
            $table->string('dep_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->string('parent_zone_name')->nullable();
            $table->string('parent_zone_code')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->boolean('applies_all_regions')->default(false);
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 8);
            $table->timestamps();
        });

        Schema::create('tb_user_parent_zone', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('parent_zone_id');
            $table->timestamps();
        });
    }
}
