<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureMobileMenuAccess;
use App\Models\Dashboard;
use App\Models\Role;
use App\Models\User;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MobileMenuAccessMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        $this->seedDashboards();
    }

    public function test_hos_list_returns_403_when_collection_menu_disabled_for_role(): void
    {
        $user = $this->userWithoutCollectionMenu();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/mobiletransaction/hos', [
            'page' => 1,
            'per_page' => 10,
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('fnsuccess', 'false')
            ->assertJsonPath('menu_key', 'collection');
    }

    public function test_firstweight_returns_403_when_menu_disabled(): void
    {
        $user = $this->userWithoutCollectionMenu();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/firstweight/hostpitals/get', []);

        $response->assertStatus(403)
            ->assertJsonPath('menu_key', 'first_weight');
    }

    public function test_transfer_menus_are_off_by_default_and_can_be_set_per_role(): void
    {
        $this->assertContains('transfer_hub', MobileHomeLayoutDefinition::MENU_KEYS);
        $this->assertContains('transfer_haul', MobileHomeLayoutDefinition::MENU_KEYS);

        // layout เดิมที่ยังไม่มี key เมนูส่งต่อ → ปิด (ไม่ให้พนักงานทั่วไปเห็นเมนูที่ไม่เกี่ยว)
        $legacy = MobileHomeLayoutDefinition::normalize(['widgets' => ['menu_tiles'], 'menus' => ['collection' => true]]);
        $this->assertFalse($legacy['menus']['transfer_hub']);
        $this->assertFalse($legacy['menus']['transfer_haul']);

        // แอดมินเห็นทุกเมนู
        $admin = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_ADMIN);
        $this->assertTrue($admin['menus']['transfer_hub']);
        $this->assertTrue($admin['menus']['transfer_haul']);

        // บันทึกจากฟอร์มตั้งค่าได้ต่อเมนู
        $fromForm = MobileHomeLayoutDefinition::fromFormInput([
            'mobile_widgets' => ['menu_tiles'],
            'mobile_menus' => ['transfer_haul' => '1', 'transfer_hub' => '0'],
        ]);
        $this->assertTrue($fromForm['menus']['transfer_haul']);
        $this->assertFalse($fromForm['menus']['transfer_hub']);
    }

    public function test_transfer_apis_follow_role_menus(): void
    {
        $driver = $this->userWithMenus('haul_only', ['transfer_haul']);
        $hubStaff = $this->userWithMenus('hub_only', ['transfer_hub']);
        $outsider = $this->userWithMenus('no_transfer', ['collection']);

        // ทีมลาก (เมนูเที่ยวส่งต่อ): ดูรายการเที่ยวได้ แต่เข้าคิวศูนย์พักและสร้างเที่ยวไม่ได้
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'GET', 'api/mobile/transfer-hub/shipments'));
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/transfer-hub/shipments/5'));
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'GET', 'api/mobile/transfer-hub/yard-queue'));
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/transfer-hub/shipments'));

        // เจ้าหน้าที่ศูนย์พัก (เมนูคิวศูนย์พัก): เข้าคิว/สร้างเที่ยวได้ แต่อัปเดตเที่ยวของทีมลากไม่ได้
        $this->assertSame(200, $this->runMenuMiddleware($hubStaff, 'GET', 'api/mobile/transfer-hub/yard-queue'));
        $this->assertSame(200, $this->runMenuMiddleware($hubStaff, 'POST', 'api/mobile/transfer-hub/shipments'));
        $this->assertSame(200, $this->runMenuMiddleware($hubStaff, 'GET', 'api/mobile/transfer-hub/shipments'));
        $this->assertSame(403, $this->runMenuMiddleware($hubStaff, 'POST', 'api/mobile/transfer-hub/shipments/5'));

        // พนักงานที่ไม่มีเมนูส่งต่อ: เข้าไม่ได้เลย
        $this->assertSame(403, $this->runMenuMiddleware($outsider, 'GET', 'api/mobile/transfer-hub/shipments'));
        $this->assertSame(403, $this->runMenuMiddleware($outsider, 'GET', 'api/mobile/transfer-hub/yard-queue'));
    }

    public function test_hauler_can_weigh_own_transfer_visit_only(): void
    {
        $driver = $this->userWithMenus('hauler', ['transfer_haul']);
        $other = $this->userWithMenus('other_hauler', ['transfer_haul']);
        $plain = $this->userWithMenus('no_menu', ['collection']);

        // รอบรับรถหมายเลข 7 เป็นของเที่ยวที่ $driver ขับ
        DB::table('tb_transfer_shipment')->insert([
            'driver_id' => $driver->id,
            'factory_visit_id' => 7,
        ]);

        // เจ้าของเที่ยว: ดูรอบ + ชั่งรถมีของ/ลงของ/ชั่งรถเปล่า ได้
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'GET', 'api/mobile/factory-visit/7'));
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/factory-visit/7/weigh-gross'));
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/factory-visit/7/mark-unloaded'));
        $this->assertSame(200, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/factory-visit/7/weigh-tare'));

        // แต่อนุมัติ/แก้น้ำหนักรายการ ต้องมีเมนู「ที่โรงกำจัด」
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/factory-visit/7/approve'));
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'POST', 'api/mobile/factory-visit/7/cargo-weights/3'));
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'GET', 'api/mobile/factory-visit/list'));

        // รอบของเที่ยวอื่น / ทีมลากคนอื่น / คนไม่มีเมนูเที่ยวส่งต่อ → ไม่ได้
        $this->assertSame(403, $this->runMenuMiddleware($driver, 'GET', 'api/mobile/factory-visit/8'));
        $this->assertSame(403, $this->runMenuMiddleware($other, 'GET', 'api/mobile/factory-visit/7'));
        $this->assertSame(403, $this->runMenuMiddleware($other, 'POST', 'api/mobile/factory-visit/7/weigh-gross'));
        $this->assertSame(403, $this->runMenuMiddleware($plain, 'GET', 'api/mobile/factory-visit/7'));
    }

    /**
     * @param  list<string>  $enabledMenus
     */
    private function userWithMenus(string $name, array $enabledMenus): User
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Menu '.$name,
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        foreach (MobileHomeLayoutDefinition::MENU_KEYS as $key) {
            $layout['menus'][$key] = in_array($key, $enabledMenus, true);
        }
        $role->dashboards()->sync([
            $default->id => ['is_default' => true, 'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE)],
        ]);

        $user = User::query()->create([
            'email' => $name.'@test.local',
            'password' => 'password',
            'uname' => $name,
            'full_name' => $name,
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        return $user->fresh(['roles']);
    }

    /** คืน HTTP status ที่ middleware ตัดสิน (200 = ปล่อยผ่านไป controller) */
    private function runMenuMiddleware(User $user, string $method, string $path): int
    {
        $request = Request::create('/'.$path, $method);
        $request->setUserResolver(fn () => $user);

        return app(EnsureMobileMenuAccess::class)
            ->handle($request, fn () => response('ok'))
            ->getStatusCode();
    }

    private function userWithoutCollectionMenu(): User
    {
        $default = Dashboard::query()->where('code', Dashboard::CODE_DEFAULT)->firstOrFail();

        $role = Role::query()->create([
            'name' => 'Checkin Only',
            'description' => 'test',
            'hierarchy_level' => 1000,
            'inactive' => 0,
            'permissions' => json_encode([]),
            'web_permissions' => json_encode([]),
            'allow_web_login' => 0,
            'allow_mobile_login' => 1,
        ]);

        $layout = MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT);
        foreach (MobileHomeLayoutDefinition::MENU_KEYS as $key) {
            $layout['menus'][$key] = $key === 'checkin_prepare';
        }

        $role->dashboards()->sync([
            $default->id => [
                'is_default' => true,
                'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ],
        ]);

        $user = User::query()->create([
            'email' => 'checkinonly@test.local',
            'password' => 'password',
            'uname' => 'checkinonly',
            'full_name' => 'Checkin Only',
            'inactive' => 0,
        ]);
        $user->roles()->attach($role->id);

        return $user->fresh(['roles']);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_transfer_shipment');
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_app_settings');
        Schema::dropIfExists('personal_access_tokens');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('uname')->nullable();
            $table->string('full_name')->nullable();
            $table->integer('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('description')->nullable();
            $table->integer('hierarchy_level')->default(0);
            $table->integer('inactive')->default(0);
            $table->json('permissions')->nullable();
            $table->json('web_permissions')->nullable();
            $table->boolean('allow_web_login')->default(true);
            $table->boolean('allow_mobile_login')->default(true);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_dashboards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->json('mobile_layout_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->smallInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_role_dashboard', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('dashboard_id');
            $table->boolean('is_default')->default(false);
            $table->json('mobile_layout_json')->nullable();
            $table->timestamps();
        });

        Schema::create('tb_transfer_shipment', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->unsignedBigInteger('factory_visit_id')->nullable();
        });

        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedDashboards(): void
    {
        Dashboard::query()->create([
            'code' => Dashboard::CODE_DEFAULT,
            'name' => 'Default',
            'description' => 'Default',
            'mobile_layout_json' => MobileHomeLayoutDefinition::presetForCode(Dashboard::CODE_DEFAULT),
            'sort_order' => 10,
            'inactive' => 0,
        ]);
    }
}
