<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Corporate\SiteSetting;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;

class ManageCorporateSiteSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'ตั้งค่าระบบ';

    protected static ?string $navigationLabel = 'ตั้งค่าเว็บไซต์';

    protected static ?string $title = 'ตั้งค่าเว็บไซต์บริษัท';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.manage-corporate-site-settings';

    public ?array $data = [];

    /** @var 'brand'|'menu'|'home'|'contact' */
    public string $activeTab = 'brand';

    /**
     * @var array<string, array{label: string, icon: string}>
     */
    public const TABS = [
        'brand' => ['label' => 'แบรนด์', 'icon' => 'heroicon-o-photo'],
        'menu' => ['label' => 'เมนู', 'icon' => 'heroicon-o-bars-3'],
        'home' => ['label' => 'หน้าแรก', 'icon' => 'heroicon-o-home'],
        'contact' => ['label' => 'ติดต่อและสถิติ', 'icon' => 'heroicon-o-phone'],
    ];

    protected $queryString = [
        'activeTab' => ['as' => 'tab', 'except' => 'brand'],
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasWebPermission('cms_settings') ?? false;
    }

    public function setActiveTab(string $tab): void
    {
        if (! array_key_exists($tab, self::TABS)) {
            return;
        }

        $this->activeTab = $tab;
    }

    public function mount(): void
    {
        if (! array_key_exists($this->activeTab, self::TABS)) {
            $this->activeTab = 'brand';
        }

        $brand = SiteSetting::getValue('brand');
        $brand = is_array($brand) ? $brand : [];
        $hero = SiteSetting::getValue('hero');
        $hero = is_array($hero) ? $hero : [];
        $defaultsHero = (array) config('corporate.defaults.hero', []);
        $nav = SiteSetting::getValue('nav_menu');
        if (! is_array($nav) || $nav === []) {
            $nav = (array) config('corporate.defaults.nav_menu', []);
        }

        $searchEnabled = SiteSetting::getValue('search_enabled');
        if ($searchEnabled === null) {
            $searchEnabled = (bool) config('corporate.defaults.search_enabled', true);
        }

        $this->form->fill([
            'logo_path' => SiteSetting::getValue('logo_path'),
            'brand_legal_name' => $brand['legal_name'] ?? config('corporate.brand.legal_name'),
            'brand_short_name' => $brand['short_name'] ?? config('corporate.brand.short_name'),
            'brand_tagline' => $brand['tagline'] ?? config('corporate.brand.tagline'),
            'search_enabled' => filter_var($searchEnabled, FILTER_VALIDATE_BOOLEAN),
            'nav_menu' => $nav,
            'hero' => array_merge($defaultsHero, $hero),
            'founded_year' => SiteSetting::getValue('founded_year') ?? config('corporate.founded_year', 2004),
            'stat_override_active_customers' => SiteSetting::getValue('stat_override_active_customers'),
            'stat_override_fleet_vehicles' => SiteSetting::getValue('stat_override_fleet_vehicles'),
            'stat_override_active_staff' => SiteSetting::getValue('stat_override_active_staff'),
            'contact_phone' => SiteSetting::getValue('contact_phone') ?? config('corporate.contact.phone'),
            'contact_email' => SiteSetting::getValue('contact_email') ?? config('corporate.contact.email'),
            'contact_line' => SiteSetting::getValue('contact_line') ?? config('corporate.contact.line'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make([
                    Forms\Components\Section::make('แบรนด์และโลโก้')
                        ->description('โลโก้ส่วนหัวและชื่อที่แสดงบนเว็บบริษัท')
                        ->icon('heroicon-o-photo')
                        ->schema([
                            Forms\Components\FileUpload::make('logo_path')
                                ->label('โลโก้ส่วนหัว')
                                ->image()
                                ->directory('corporate/brand')
                                ->disk('public')
                                ->imageEditor()
                                ->helperText('ว่างไว้ = ใช้โลโก้เริ่มต้นของระบบ')
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('brand_short_name')->label('ชื่อสั้น')->maxLength(40),
                            Forms\Components\TextInput::make('brand_legal_name')->label('ชื่อนิติบุคคล')->maxLength(255),
                            Forms\Components\TextInput::make('brand_tagline')->label('สโลแกน')->maxLength(255)->columnSpanFull(),
                        ])->columns(2),
                ])->visible(fn (): bool => $this->activeTab === 'brand'),

                Forms\Components\Group::make([
                    Forms\Components\Section::make('เมนูนำทาง')
                        ->description('ใช้คีย์เช่น home, home#about, news, operations หรือ URL เต็ม — ลากเพื่อเรียงลำดับ')
                        ->icon('heroicon-o-bars-3')
                        ->schema([
                            Forms\Components\Repeater::make('nav_menu')
                                ->label('รายการเมนู')
                                ->schema([
                                    Forms\Components\TextInput::make('label')->label('ข้อความ')->required()->maxLength(80),
                                    Forms\Components\TextInput::make('href')->label('ลิงก์ / คีย์')->required()->maxLength(255),
                                    Forms\Components\Toggle::make('enabled')->label('แสดง')->default(true),
                                ])
                                ->columns(3)
                                ->reorderable()
                                ->collapsible()
                                ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                                ->defaultItems(0)
                                ->addActionLabel('เพิ่มเมนู')
                                ->columnSpanFull(),
                        ]),
                ])->visible(fn (): bool => $this->activeTab === 'menu'),

                Forms\Components\Group::make([
                    Forms\Components\Section::make('ค้นหา')
                        ->description('ไอคอนค้นหาและโมดัลบนหน้าเว็บ')
                        ->icon('heroicon-o-magnifying-glass')
                        ->schema([
                            Forms\Components\Toggle::make('search_enabled')
                                ->label('เปิดฟังก์ชันค้นหาบนหน้าเว็บ')
                                ->helperText('เมื่อเปิด จะแสดงไอคอนค้นหาและโมดัลตาม mockup'),
                        ]),

                    Forms\Components\Section::make('ข้อความและปุ่ม')
                        ->description('หัวข้อ คำอธิบาย และปุ่มเรียกใช้ใน Hero')
                        ->icon('heroicon-o-pencil-square')
                        ->collapsible()
                        ->schema([
                            Forms\Components\TextInput::make('hero.eyebrow')->label('ป้ายเล็ก (eyebrow)')->maxLength(80),
                            Forms\Components\TextInput::make('hero.title_line1')->label('หัวข้อบรรทัด 1')->maxLength(120),
                            Forms\Components\TextInput::make('hero.title_line2')->label('หัวข้อบรรทัด 2 (สีเขียว)')->maxLength(120),
                            Forms\Components\Textarea::make('hero.body')->label('คำอธิบาย')->rows(4)->columnSpanFull(),
                            Forms\Components\TextInput::make('hero.primary_cta_label')->label('ปุ่มหลัก — ข้อความ'),
                            Forms\Components\TextInput::make('hero.primary_cta_href')->label('ปุ่มหลัก — ลิงก์'),
                            Forms\Components\TextInput::make('hero.secondary_cta_label')->label('ปุ่มรอง — ข้อความ'),
                            Forms\Components\TextInput::make('hero.secondary_cta_href')->label('ปุ่มรอง — ลิงก์'),
                        ])->columns(2),

                    Forms\Components\Section::make('สื่อและ ISO')
                        ->description('วิดีโอ ภาพปก และการ์ดรับรองมาตรฐาน')
                        ->icon('heroicon-o-film')
                        ->collapsible()
                        ->collapsed()
                        ->schema([
                            Forms\Components\Toggle::make('hero.show_video')->label('แสดงวิดีโอ'),
                            Forms\Components\Toggle::make('hero.show_cert_card')->label('แสดงการ์ด ISO'),
                            Forms\Components\TextInput::make('hero.video_url')->label('URL วิดีโอ')->url()->columnSpanFull(),
                            Forms\Components\FileUpload::make('hero.video_poster_path')
                                ->label('ภาพปกวิดีโอ / พื้นหลัง')
                                ->image()
                                ->directory('corporate/hero')
                                ->disk('public')
                                ->imageEditor()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('hero.cert_kicker')->label('ISO — หัวเล็ก'),
                            Forms\Components\TextInput::make('hero.cert_title')->label('ISO — หัวข้อ'),
                            Forms\Components\Textarea::make('hero.cert_body')->label('ISO — รายละเอียด')->rows(2)->columnSpanFull(),
                            Forms\Components\TagsInput::make('hero.cert_chips')->label('ป้าย ISO')->placeholder('เพิ่มป้าย')->columnSpanFull(),
                        ])->columns(2),
                ])->visible(fn (): bool => $this->activeTab === 'home'),

                Forms\Components\Group::make([
                    Forms\Components\Section::make('ติดต่อ')
                        ->description('ข้อมูลติดต่อที่แสดงบนหน้าเว็บ')
                        ->icon('heroicon-o-phone')
                        ->schema([
                            Forms\Components\TextInput::make('contact_phone')->label('โทรศัพท์'),
                            Forms\Components\TextInput::make('contact_email')->label('อีเมล')->email(),
                            Forms\Components\TextInput::make('contact_line')->label('LINE ID'),
                        ])->columns(2),

                    Forms\Components\Section::make('สถิติสาธารณะ')
                        ->description('ว่างไว้ = คำนวณจากข้อมูล WTMS อัตโนมัติ')
                        ->icon('heroicon-o-chart-bar')
                        ->collapsible()
                        ->schema([
                            Forms\Components\TextInput::make('founded_year')
                                ->label('ปีก่อตั้ง')
                                ->numeric()
                                ->required(fn (): bool => $this->activeTab === 'contact'),
                            Forms\Components\TextInput::make('stat_override_active_customers')->label('บังคับจำนวนลูกค้า')->numeric(),
                            Forms\Components\TextInput::make('stat_override_fleet_vehicles')->label('บังคับจำนวนรถ')->numeric(),
                            Forms\Components\TextInput::make('stat_override_active_staff')->label('บังคับจำนวนบุคลากร')->numeric(),
                        ])->columns(2),
                ])->visible(fn (): bool => $this->activeTab === 'contact'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        SiteSetting::setValue('logo_path', $this->normalizeUploadPath($state['logo_path'] ?? null));
        SiteSetting::setValue('brand', [
            'legal_name' => $state['brand_legal_name'] ?: null,
            'short_name' => $state['brand_short_name'] ?: null,
            'tagline' => $state['brand_tagline'] ?: null,
        ]);
        SiteSetting::setValue('search_enabled', (bool) ($state['search_enabled'] ?? true));
        SiteSetting::setValue('nav_menu', array_values($state['nav_menu'] ?? []));

        $hero = is_array($state['hero'] ?? null) ? $state['hero'] : [];
        $hero['video_poster_path'] = $this->normalizeUploadPath($hero['video_poster_path'] ?? null);
        $hero['background_image_path'] = $this->normalizeUploadPath($hero['background_image_path'] ?? null);
        SiteSetting::setValue('hero', $hero);

        SiteSetting::setValue('founded_year', (int) $state['founded_year']);
        SiteSetting::setValue('contact_phone', $state['contact_phone'] ?: null);
        SiteSetting::setValue('contact_email', $state['contact_email'] ?: null);
        SiteSetting::setValue('contact_line', $state['contact_line'] ?: null);

        foreach (['stat_override_active_customers', 'stat_override_fleet_vehicles', 'stat_override_active_staff'] as $key) {
            $v = $state[$key] ?? null;
            if ($v === null || $v === '') {
                SiteSetting::query()->where('key', $key)->delete();
                Cache::forget('corporate_site_setting:'.$key);
            } else {
                SiteSetting::setValue($key, (int) $v);
            }
        }

        Cache::forget('corporate_stats_summary_v1');

        AuditLog::logActivity(
            'cms_settings',
            'CMS บันทึกตั้งค่าเว็บไซต์บริษัท',
            [
                'founded_year' => (int) $state['founded_year'],
                'search_enabled' => (bool) ($state['search_enabled'] ?? true),
                'nav_count' => count($state['nav_menu'] ?? []),
            ]
        );

        Notification::make()->title('บันทึกแล้ว')->success()->send();
    }

    private function normalizeUploadPath(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }
}
