<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login as CmsLogin;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class CorporateCmsLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'corporate.cms_path' => 'cms',
            'cache.default' => 'array',
        ]);

        $this->ensureSchema();
    }

    public function test_login_page_shows_wtms_style_labels(): void
    {
        $this->get('/cms/login')
            ->assertOk()
            ->assertSee('รหัสพนักงาน หรือ อีเมล', false)
            ->assertSee('Corporate CMS', false)
            ->assertSee('Energy for Environment', false);
    }

    public function test_can_login_with_uname(): void
    {
        User::query()->create([
            'uname' => 'PAITOON.P',
            'user_code' => 'PAITOON.P',
            'email' => 'cms-user@example.com',
            'password' => Hash::make('secret12'),
            'inactive' => 0,
            'full_name' => 'Test CMS',
        ]);

        Livewire::test(CmsLogin::class)
            ->fillForm([
                'login' => 'PAITOON.P',
                'password' => 'secret12',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_can_login_with_email(): void
    {
        User::query()->create([
            'uname' => 'STAFF01',
            'user_code' => 'STAFF01',
            'email' => 'staff-cms@example.com',
            'password' => Hash::make('secret12'),
            'inactive' => 0,
            'full_name' => 'Staff CMS',
        ]);

        Livewire::test(CmsLogin::class)
            ->fillForm([
                'login' => 'staff-cms@example.com',
                'password' => 'secret12',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_rejects_bad_password(): void
    {
        User::query()->create([
            'uname' => 'BADPASS',
            'user_code' => 'BADPASS',
            'email' => 'bad@example.com',
            'password' => Hash::make('secret12'),
            'inactive' => 0,
        ]);

        Livewire::test(CmsLogin::class)
            ->fillForm([
                'login' => 'BADPASS',
                'password' => 'wrong-password',
            ])
            ->call('authenticate')
            ->assertHasFormErrors(['login']);

        $this->assertGuest();
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('tb_user');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_role_user');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_audit_logs');
        Schema::dropIfExists('tb_audit_log');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('full_name')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedTinyInteger('user_level')->default(0);
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('hierarchy_level')->default(0);
            $table->boolean('allow_web_login')->default(true);
            $table->boolean('allow_mobile_login')->default(true);
            $table->json('web_permissions')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('tb_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action')->nullable();
            $table->string('model_type')->nullable();
            $table->string('model_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address')->nullable();
            $table->text('user_agent')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
}