<?php

namespace App\Filament\Widgets;

use App\Models\Corporate\ContactLead;
use App\Models\Corporate\Faq;
use App\Models\Corporate\Partner;
use App\Models\Corporate\Post;
use App\Support\CorporateSite;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CmsStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        try {
            $unreadLeads = \Illuminate\Support\Facades\Schema::hasTable('corporate_contact_leads')
                ? ContactLead::query()->whereNull('read_at')->count()
                : 0;
            $publishedPosts = \Illuminate\Support\Facades\Schema::hasTable('corporate_posts')
                ? Post::published()->count()
                : 0;
            $faqs = \Illuminate\Support\Facades\Schema::hasTable('corporate_faqs')
                ? Faq::query()->where('is_published', true)->count()
                : 0;
            $partners = \Illuminate\Support\Facades\Schema::hasTable('corporate_partners')
                ? Partner::query()->where('is_published', true)->count()
                : 0;
        } catch (\Throwable) {
            $unreadLeads = $publishedPosts = $faqs = $partners = 0;
        }

        return [
            Stat::make('ข่าวเผยแพร่', number_format($publishedPosts))
                ->description('แสดงบนเว็บสาธารณะ')
                ->descriptionIcon('heroicon-m-newspaper')
                ->color('primary')
                ->url(route('filament.cms.resources.posts.index')),
            Stat::make('ใบติดต่อยังไม่อ่าน', number_format($unreadLeads))
                ->description($unreadLeads > 0 ? 'มีรายการรอตรวจสอบ' : 'ไม่มีค้าง')
                ->descriptionIcon('heroicon-m-inbox')
                ->color($unreadLeads > 0 ? 'warning' : 'success')
                ->url(route('filament.cms.resources.contact-leads.index')),
            Stat::make('FAQ / พันธมิตร', number_format($faqs).' / '.number_format($partners))
                ->description('รายการที่เผยแพร่')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('gray'),
            Stat::make('เว็บสาธารณะ', 'เปิดดู')
                ->description(CorporateSite::publicPrefix() !== '' ? '/'.CorporateSite::publicPrefix() : 'โดเมนสาธารณะ')
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('info')
                ->url(CorporateSite::url())
                ->openUrlInNewTab(),
        ];
    }
}
