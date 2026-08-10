<?php

namespace Tests\Feature;

use App\Models\Corporate\Post;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CorporatePublicRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'corporate.public_prefix' => 'corporate',
            'corporate.public_domain' => null,
            'cache.default' => 'array',
        ]);

        $this->ensureCorporateSchema();
    }

    public function test_home_page_ok(): void
    {
        $response = $this->get('/corporate');
        $response->assertOk();
        $response->assertSee('TES', false);
        $response->assertSee('Industrial Vitality', false);
        $response->assertSee('search-modal', false);
        $response->assertSee('พันธมิตรด้านการจัดการ', false);
    }

    public function test_search_json_endpoint(): void
    {
        Post::query()->create([
            'title' => 'ข่าวค้นหา JSON',
            'slug' => 'search-json-hit',
            'excerpt' => 'สรุปค้นหา',
            'body' => '<p>เนื้อหา</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->getJson('/corporate/search?q=ค้นหา&json=1')
            ->assertOk()
            ->assertJsonPath('results.0.title', 'ข่าวค้นหา JSON');
    }

    public function test_news_index_and_published_show(): void
    {
        Post::query()->create([
            'title' => 'ข่าวทดสอบ Corporate',
            'slug' => 'news-test-corp',
            'excerpt' => 'สรุป',
            'body' => '<p>เนื้อหา</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        Post::query()->create([
            'title' => 'แบบร่าง',
            'slug' => 'draft-hidden',
            'status' => 'draft',
            'published_at' => null,
        ]);

        $this->get('/corporate/news')->assertOk()->assertSee('ข่าวทดสอบ Corporate')->assertDontSee('แบบร่าง');
        $this->get('/corporate/news/news-test-corp')->assertOk()->assertSee('เนื้อหา');
        $this->get('/corporate/news/draft-hidden')->assertNotFound();
    }

    public function test_contact_form_stores_lead(): void
    {
        $this->from('/corporate#contact')
            ->post('/corporate/contact', [
                'name' => 'ทดสอบ',
                'email' => 'test@example.com',
                'message' => 'สนใจบริการ',
                'website' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('corporate_contact_leads', [
            'email' => 'test@example.com',
            'name' => 'ทดสอบ',
        ]);
    }

    public function test_operations_page_ok(): void
    {
        $this->get('/corporate/operations')->assertOk();
    }

    public function test_cms_login_page_ok(): void
    {
        $this->get('/cms/login')->assertOk();
    }

    private function ensureCorporateSchema(): void
    {
        if (! Schema::hasTable('corporate_posts')) {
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

        if (! Schema::hasTable('corporate_faqs')) {
            Schema::create('corporate_faqs', function (Blueprint $table) {
                $table->id();
                $table->string('question');
                $table->text('answer');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_partners')) {
            Schema::create('corporate_partners', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('logo_path')->nullable();
                $table->string('url')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_contact_leads')) {
            Schema::create('corporate_contact_leads', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('organization')->nullable();
                $table->string('email');
                $table->string('phone')->nullable();
                $table->text('message');
                $table->string('ip', 45)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_site_settings')) {
            Schema::create('corporate_site_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }

        foreach (['corporate_posts', 'corporate_faqs', 'corporate_partners', 'corporate_contact_leads', 'corporate_site_settings'] as $table) {
            if (Schema::hasTable($table)) {
                Schema::getConnection()->table($table)->delete();
            }
        }
    }
}
