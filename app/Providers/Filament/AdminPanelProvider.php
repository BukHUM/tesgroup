<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login as CmsLogin;
use App\Filament\Pages\Dashboard as CmsDashboard;
use App\Filament\Widgets\CmsStatsOverview;
use App\Support\CorporateSite;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('cms')
            ->path(CorporateSite::cmsPath())
            ->login(CmsLogin::class)
            ->brandName('TES Corporate CMS')
            ->brandLogo(asset('logo-removebg-preview.png'))
            ->brandLogoHeight('4.5rem')
            ->favicon(asset('favicon.svg'))
            ->font('Prompt')
            ->colors([
                'primary' => Color::hex('#1e88e5'),
            ])
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(MaxWidth::Full)
            ->navigationGroups([
                NavigationGroup::make('เนื้อหาเว็บไซต์')->collapsible(),
                NavigationGroup::make('ติดต่อจากเว็บ')->collapsible(),
                NavigationGroup::make('ตั้งค่าระบบ')->collapsible(),
            ])
            ->userMenuItems([
                'wtms' => MenuItem::make()
                    ->label('กลับสู่ WTMS')
                    ->icon('heroicon-o-arrow-left')
                    ->url(url('/'))
                    ->sort(-20),
                'public' => MenuItem::make()
                    ->label('ดูเว็บสาธารณะ')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn (): string => CorporateSite::url())
                    ->openUrlInNewTab()
                    ->sort(-10),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@include(\'filament.hooks.cms-auth-styles\')'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_START,
                fn (): string => view('filament.hooks.cms-topbar-title')->render(),
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                CmsDashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                CmsStatsOverview::class,
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
