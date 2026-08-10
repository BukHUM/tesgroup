<?php

namespace Tests\Unit;

use App\Models\Corporate\SiteSetting;
use App\Services\Corporate\CorporateSiteContentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CorporateSiteContentServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'corporate.public_prefix' => 'corporate',
            'corporate.public_domain' => null,
            'cache.default' => 'array',
        ]);

        if (! Schema::hasTable('corporate_site_settings')) {
            Schema::create('corporate_site_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }

        Schema::getConnection()->table('corporate_site_settings')->delete();
        Cache::flush();
    }

    public function test_defaults_include_mockup_nav_and_search_enabled(): void
    {
        $svc = app(CorporateSiteContentService::class);

        $this->assertTrue($svc->searchEnabled());
        $labels = collect($svc->navItems())->pluck('label')->all();
        $this->assertContains('หน้าแรก', $labels);
        $this->assertContains('ข่าวสาร', $labels);

        $hero = $svc->hero();
        $this->assertSame('Industrial Vitality', $hero['eyebrow']);
        $this->assertStringContainsString('มูลฝอยอย่างยั่งยืน', (string) $hero['title_line2']);
    }

    public function test_cms_overrides_logo_search_menu_and_hero(): void
    {
        SiteSetting::setValue('search_enabled', false);
        SiteSetting::setValue('nav_menu', [
            ['label' => 'หน้าหลัก', 'href' => 'home', 'enabled' => true],
            ['label' => 'ซ่อน', 'href' => 'news', 'enabled' => false],
        ]);
        SiteSetting::setValue('hero', [
            'eyebrow' => 'Custom Eyebrow',
            'title_line1' => 'หัวข้อทดสอบ',
            'title_line2' => 'บรรทัดสอง',
        ]);
        SiteSetting::setValue('logo_path', 'corporate/brand/custom.png');

        Cache::flush();
        $svc = app(CorporateSiteContentService::class);

        $this->assertFalse($svc->searchEnabled());
        $this->assertCount(1, $svc->navItems());
        $this->assertSame('หน้าหลัก', $svc->navItems()[0]['label']);
        $this->assertSame('Custom Eyebrow', $svc->hero()['eyebrow']);
        $this->assertStringContainsString('corporate/brand/custom.png', $svc->logoUrl());
    }
}
