<?php

namespace Tests\Unit;

use App\Models\Corporate\Post;
use App\Models\Role;
use App\Models\User;
use App\Observers\CorporateCmsModelObserver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CorporateCmsPublishGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureSchema();
        Post::observe(CorporateCmsModelObserver::class);
    }

    public function test_editor_without_publish_cannot_set_published_status(): void
    {
        $role = Role::query()->create([
            'name' => 'CMS Editor No Publish',
            'hierarchy_level' => 100,
            'allow_web_login' => true,
            'inactive' => 0,
            'web_permissions' => [
                'cms_access' => true,
                'cms_news' => true,
                'cms_publish' => false,
            ],
        ]);

        $user = User::query()->create([
            'uname' => 'EDITOR01',
            'user_code' => 'EDITOR01',
            'email' => 'editor@example.com',
            'password' => Hash::make('secret12'),
            'inactive' => 0,
            'full_name' => 'Editor',
        ]);
        $user->roles()->attach($role->id);

        $this->actingAs($user);

        $post = Post::query()->create([
            'title' => 'ข่าวทดสอบ',
            'slug' => 'news-gate-1',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($post->fresh()->published_at);
        $this->assertSame($user->id, $post->fresh()->created_by);
    }

    public function test_publisher_can_set_published_status(): void
    {
        $role = Role::query()->create([
            'name' => 'CMS Publisher',
            'hierarchy_level' => 100,
            'allow_web_login' => true,
            'inactive' => 0,
            'web_permissions' => [
                'cms_access' => true,
                'cms_news' => true,
                'cms_publish' => true,
            ],
        ]);

        $user = User::query()->create([
            'uname' => 'PUB01',
            'user_code' => 'PUB01',
            'email' => 'pub@example.com',
            'password' => Hash::make('secret12'),
            'inactive' => 0,
            'full_name' => 'Publisher',
        ]);
        $user->roles()->attach($role->id);

        $this->actingAs($user);

        $post = Post::query()->create([
            'title' => 'ข่าวเผยแพร่ได้',
            'slug' => 'news-gate-2',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame($user->id, $post->fresh()->created_by);
    }

    private function ensureSchema(): void
    {
        Schema::dropIfExists('corporate_posts');
        Schema::dropIfExists('tb_user_roles');
        Schema::dropIfExists('tb_roles');
        Schema::dropIfExists('tb_user');

        Schema::create('tb_user', function (Blueprint $table) {
            $table->id();
            $table->string('uname')->nullable();
            $table->string('user_code', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('full_name')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('hierarchy_level')->default(0);
            $table->boolean('allow_web_login')->default(true);
            $table->json('web_permissions')->nullable();
            $table->unsignedTinyInteger('inactive')->default(0);
            $table->timestamps();
        });

        Schema::create('tb_user_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('corporate_posts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }
}
