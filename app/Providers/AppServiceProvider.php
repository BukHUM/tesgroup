<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use App\Models\AuditLog;
use App\Models\FeedbackTicket;
use App\Policies\FeedbackTicketPolicy;
use App\Models\FeedbackTicketAttachment;
use App\Policies\FeedbackTicketAttachmentPolicy;
use App\Observers\AuditableModelObserver;
use App\Observers\CorporateCmsModelObserver;
use App\Observers\TransactionObserver;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use App\Support\PortalSession;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use App\Services\DeployInfoService;
use App\Services\Corporate\CorporateSiteContentService;
use App\View\Composers\PortalHeaderComposer;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\AppSettingService::class);

        // Fruitcake Debugbar: โดยค่าเริ่มจะปิดถ้า APP_ENV=production แม้ APP_DEBUG=true (ดู LaravelDebugbar::canBeEnabled).
        // บน staging ที่ใช้ APP_ENV=production ให้ตั้ง DEBUGBAR_ALLOW_ON_PRODUCTION=true ใน .env (ห้ามบน production จริง)
        if (filter_var(env('DEBUGBAR_ALLOW_ON_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN)) {
            config(['debugbar.force_allow_enable' => true]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! $this->app->runningInConsole() && class_exists(\Fruitcake\LaravelDebugbar\Facades\Debugbar::class)) {
            $request = request();
            if ($request && ($request->expectsJson() || $request->ajax())) {
                \Fruitcake\LaravelDebugbar\Facades\Debugbar::disable();
            }
        }

        Gate::policy(FeedbackTicket::class, FeedbackTicketPolicy::class);
        Gate::policy(FeedbackTicketAttachment::class, FeedbackTicketAttachmentPolicy::class);

        // Set timezone for the application
        date_default_timezone_set(config('app.timezone'));
        
        // Set timezone for Carbon
        Carbon::setLocale('th');

        Paginator::defaultView('vendor.pagination.tes');

        $this->ensureStorageFrameworkDirectoriesExist();

        // ให้ route()/redirect() ใช้โฮสต์ + base path จริง (รองรับ XAMPP ใน subdirectory เช่น /tesgroup/public)
        if (! $this->app->runningInConsole()) {
            $root = rtrim((string) request()->root(), '/');
            if ($root !== '') {
                URL::forceRootUrl($root);
            }
        }

        // Register Blade directives for datetime formatting
        Blade::directive('datetime', function ($expression) {
            return "<?php echo \App\Helpers\DateTimeHelper::format($expression); ?>";
        });

        Blade::directive('date', function ($expression) {
            return "<?php echo \App\Helpers\DateTimeHelper::formatDate($expression); ?>";
        });

        Blade::directive('time', function ($expression) {
            return "<?php echo \App\Helpers\DateTimeHelper::formatTime($expression); ?>";
        });

        Blade::directive('datetimeCompact', function ($expression) {
            return "<?php echo \App\Helpers\DateTimeHelper::formatCompact($expression); ?>";
        });

        Blade::directive('dateCompact', function ($expression) {
            return "<?php echo \App\Helpers\DateTimeHelper::formatDateCompact($expression); ?>";
        });

        $this->registerAuditableModelObservers();
        $this->warnIfCacheEnvMismatch();
        $this->configurePortalRateLimiting();
        $this->configureMobileAppLogging();
        $this->shareDeployInfoWithLayouts();
        $this->registerPortalViewComposers();
        $this->registerCorporateViewComposers();
    }

    protected function registerPortalViewComposers(): void
    {
        View::composer('portal.partials.header', PortalHeaderComposer::class);
    }

    protected function registerCorporateViewComposers(): void
    {
        View::composer('corporate.*', function ($view): void {
            try {
                $content = app(CorporateSiteContentService::class);
            } catch (\Throwable) {
                return;
            }

            $data = $view->getData();
            $defaults = [
                'brand' => $content->brand(),
                'contact' => $content->contact(),
                'siteLogoUrl' => $content->logoUrl(),
                'navItems' => $content->navItems(),
                'searchEnabled' => $content->searchEnabled(),
                'hero' => $content->hero(),
            ];

            foreach ($defaults as $key => $value) {
                if (! array_key_exists($key, $data)) {
                    $view->with($key, $value);
                }
            }
        });
    }

    protected function shareDeployInfoWithLayouts(): void
    {
        View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            $showDeployInfo = $user !== null && (
                $user->isAdmin()
                || $user->hasWebPermission('system_health')
                || $user->hasWebPermission('settings')
            );

            $view->with('showDeployInfo', $showDeployInfo);
            $view->with('deployInfo', $showDeployInfo
                ? app(DeployInfoService::class)->snapshot()
                : ['available' => false]);
        });
    }

    protected function configureMobileAppLogging(): void
    {
        try {
            app(\App\Services\Mobile\MobileAppLoggingService::class)->applyMonologRetention();
        } catch (\Throwable) {
            // DB อาจยังไม่พร้อมระหว่าง migrate / install
        }
    }

    protected function configurePortalRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $id = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($id.'|'.($request->ip() ?? 'unknown'));
        });

        RateLimiter::for('api-login', function (Request $request) {
            $id = strtolower(trim((string) (
                $request->input('uname')
                ?? $request->input('device_id')
                ?? $request->input('user_code')
                ?? ''
            )));

            return Limit::perMinute(5)->by($id.'|'.($request->ip() ?? 'unknown'));
        });

        RateLimiter::for('portal-auth', function (Request $request) {
            return Limit::perMinute(12)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('portal', function (Request $request) {
            $key = session(PortalSession::KEY_LINE_USER_ID)
                ?? session(PortalSession::KEY_EMAIL)
                ?? $request->ip()
                ?? 'unknown';

            return Limit::perMinute(120)->by((string) $key);
        });

        RateLimiter::for('corporate-contact', function (Request $request) {
            return Limit::perMinute(6)->by($request->ip() ?? 'unknown');
        });
    }

    /**
     * สร้างโฟลเดอร์ storage/framework ที่ Laravel ต้องเขียน (cache สร้างย่อย d9/78 ตอน runtime)
     */
    /**
     * แจ้งเมื่อ .env ตั้ง CACHE_STORE แล้ว แต่ config ที่รันจริงยังเป็น driver อื่น (มักเพราะ config:cache ค้าง)
     */
    protected function warnIfCacheEnvMismatch(): void
    {
        $envStore = env('CACHE_STORE') ?? env('CACHE_DRIVER');
        if ($envStore === null || $envStore === '') {
            return;
        }

        $configured = (string) config('cache.default');
        if (strtolower((string) $envStore) !== strtolower($configured)) {
            Log::warning('CACHE_STORE ใน .env ไม่ตรงกับ config ที่ใช้งานจริง', [
                'env_cache_store' => $envStore,
                'config_cache_default' => $configured,
                'hint' => 'รัน php artisan config:clear แล้วตรวจว่าใน .env ใช้ CACHE_STORE=database (ตัวพิมพ์ใหญ่)',
            ]);
        }
    }

    protected function ensureStorageFrameworkDirectoriesExist(): void
    {
        $paths = [
            storage_path('app'),
            storage_path('app/public'),
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
        ];

        foreach ($paths as $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
        }
    }

    protected function registerAuditableModelObservers(): void
    {
        $exclude = [
            AuditLog::class,
            \App\Models\MyUser::class,
            \App\Models\User::class,
            \App\Models\Car::class,
            \App\Models\Notification::class,
            // LINE integration — หลีกเลี่ยง audit ซ้ำกับ HospitalLineRecipient (เช่น ลบผู้รับแล้วสร้าง pending กลับ)
            \App\Models\LinePendingLink::class,
            \App\Models\LineMessageLog::class,
            \App\Models\HospitalLineRecipient::class,
            \App\Models\FeedbackTicketActivity::class,
        ];

        $modelsPath = app_path('Models');
        foreach (File::allFiles($modelsPath) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = ltrim(str_replace($modelsPath, '', $file->getPathname()), DIRECTORY_SEPARATOR);
            $class = 'App\\Models\\'.str_replace(['/', '\\'], '\\', substr($relative, 0, -4));

            if (str_contains($class, '\\Concerns\\')) {
                continue;
            }

            if (! class_exists($class) || in_array($class, $exclude, true)) {
                continue;
            }

            if (! is_subclass_of($class, Model::class)) {
                continue;
            }

            if ($class === Transaction::class) {
                $class::observe([AuditableModelObserver::class, TransactionObserver::class]);
            } else {
                $class::observe(AuditableModelObserver::class);
            }
        }

        $cmsObserver = CorporateCmsModelObserver::class;
        foreach ([
            \App\Models\Corporate\Post::class,
            \App\Models\Corporate\Faq::class,
            \App\Models\Corporate\Partner::class,
        ] as $cmsModel) {
            $cmsModel::observe($cmsObserver);
        }
    }
}
