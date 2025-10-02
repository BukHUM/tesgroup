<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set timezone for the application
        date_default_timezone_set(config('app.timezone'));
        
        // Set timezone for Carbon
        Carbon::setLocale('th');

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
    }
}
