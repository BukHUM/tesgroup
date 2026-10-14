<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Navigation;
use App\Support\PanelState;
use App\Support\PerPage;
use App\Support\QueryMonitor;
use App\Support\ThaiDate;
use App\Support\UserPreferences;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Project conventions in one provider, so AppServiceProvider and the framework stay untouched.
 * Register it in bootstrap/providers.php.
 */
final class ProjectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(QueryMonitor::class);

        // Per-request services: preferences load once per request, never leak between users.
        $this->app->scoped(UserPreferences::class);
        $this->app->scoped(Navigation::class);
        $this->app->scoped(PanelState::class);
    }

    public function boot(): void
    {
        $production = $this->app->isProduction();

        // Catch N+1, missing attributes and silently discarded attributes outside production.
        Model::shouldBeStrict(! $production);
        DB::prohibitDestructiveCommands($production);

        if ($production) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => $production
            ? Password::min(12)->mixedCase()->numbers()->uncompromised()
            : Password::min(8));

        $this->registerThaiDate();
        $this->registerPagination();
        $this->registerQueryMonitor();

        // The app layout (and its sidebar) receives the navigation built for the current user.
        View::composer('components.layouts.app', fn ($view) => $view->with('navigation', $this->app->make(Navigation::class)));
    }

    private function registerThaiDate(): void
    {
        // Regular closures (not fn) so Carbon can bind $this to the date instance.
        Carbon::macro('toThaiDate', function (): string {
            /** @var Carbon $this */
            return ThaiDate::short($this);
        });
        Carbon::macro('toThaiDateTime', function (): string {
            /** @var Carbon $this */
            return ThaiDate::shortDateTime($this);
        });

        Blade::directive('thaidate', fn (string $expr): string => "<?php echo e(\\App\\Support\\ThaiDate::short({$expr})); ?>");
        Blade::directive('thaidatetime', fn (string $expr): string => "<?php echo e(\\App\\Support\\ThaiDate::shortDateTime({$expr})); ?>");
    }

    private function registerPagination(): void
    {
        // $query->paginateFromRequest() → page size from ?per_page (whitelisted), query string kept.
        Builder::macro('paginateFromRequest', function (array $columns = ['*']): LengthAwarePaginator {
            /** @var Builder<Model> $this */
            return $this->paginate(PerPage::fromRequest(), $columns)->withQueryString();
        });
    }

    private function registerQueryMonitor(): void
    {
        if (! config('project.query_monitor.enabled')) {
            return;
        }

        $monitor = $this->app->make(QueryMonitor::class);

        DB::listen($monitor->record(...));

        // Tests reset/inspect the monitor themselves (Tests\Concerns\AssertsQueries).
        if (! $this->app->runningUnitTests()) {
            $this->app->terminating(fn () => $monitor->reportAndReset(request()->method().' '.request()->path()));
        }
    }
}
