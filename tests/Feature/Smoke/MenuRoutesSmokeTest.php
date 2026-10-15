<?php

declare(strict_types=1);

namespace Tests\Feature\Smoke;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Hits every sidebar menu GET route (plus high-risk detail routes) as Admin.
 * Fails on HTTP 500 or any MissingAttribute / LazyLoading / DiscardedAttribute
 * violation collected while Model::shouldBeStrict() is on (APP_ENV=testing).
 *
 * Opt-in: phpunit.xml defaults to sqlite :memory:, and full migrate:fresh on
 * tesgroup_test is currently blocked by a legacy migration. Run with:
 *
 *   MENU_ROUTES_SMOKE=1 DB_CONNECTION=mysql DB_DATABASE=tesgroup php artisan test --filter=MenuRoutesSmokeTest
 *
 * Uses DatabaseTransactions (no migrate:fresh) so the live schema is reused safely.
 */
final class MenuRoutesSmokeTest extends TestCase
{
    use DatabaseTransactions;

    /** @var list<string> */
    private array $strictViolations = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! filter_var(env('MENU_ROUTES_SMOKE', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('Set MENU_ROUTES_SMOKE=1 (and MySQL DB with schema) to run menu HTTP smoke.');
        }

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Menu route smoke requires MySQL/MariaDB.');
        }

        if (! Schema::hasTable('tb_user') || ! Schema::hasTable('tb_roles')) {
            $this->markTestSkipped('Menu route smoke needs an existing migrated schema (tb_user / tb_roles).');
        }

        $this->captureStrictViolations();
        $this->actingAs($this->resolveAdminUser());
    }

    protected function tearDown(): void
    {
        Model::handleMissingAttributeViolationUsing(null);
        Model::handleLazyLoadingViolationUsing(null);
        Model::handleDiscardedAttributeViolationUsing(null);

        parent::tearDown();
    }

    public function test_navigation_and_detail_routes_do_not_500_or_violate_strict_mode(): void
    {
        $failures = [];

        foreach ($this->smokeGetTargets() as $label => $uri) {
            $this->strictViolations = [];

            try {
                $response = $this->get($uri);
            } catch (\Throwable $e) {
                $failures[] = "{$label} ({$uri}): exception ".$e::class.' — '.$e->getMessage();

                continue;
            }

            $status = $response->getStatusCode();
            // 200 OK, 302 redirect, 403 forbidden (permission) are acceptable.
            if ($status === 500) {
                $hint = '';
                $exception = $response->exception;
                if ($exception instanceof \Throwable) {
                    $hint = ' — '.$exception::class.': '.mb_strimwidth($exception->getMessage(), 0, 180, '…');
                }
                $failures[] = "{$label} ({$uri}): HTTP 500{$hint}";
            }

            if ($this->strictViolations !== []) {
                $failures[] = "{$label} ({$uri}): ".implode('; ', $this->strictViolations);
            }
        }

        $this->assertSame([], $failures, "Strict/menu smoke failures:\n".implode("\n", $failures));
    }

    private function captureStrictViolations(): void
    {
        Model::handleMissingAttributeViolationUsing(function (Model $model, string $key): void {
            $this->strictViolations[] = 'MissingAttribute '.$model::class.'.'.$key;
        });

        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            $this->strictViolations[] = 'LazyLoading '.$model::class.'.'.$relation;
        });

        Model::handleDiscardedAttributeViolationUsing(function (Model $model, array $keys): void {
            $this->strictViolations[] = 'DiscardedAttribute '.$model::class.' ['.implode(',', $keys).']';
        });
    }

    /**
     * @return array<string, string> label => absolute path
     */
    private function smokeGetTargets(): array
    {
        $targets = [];

        foreach ((array) config('navigation', []) as $entry) {
            foreach ($entry['items'] ?? [$entry] as $item) {
                $name = (string) ($item['route'] ?? '');
                if ($name === '' || ! Route::has($name)) {
                    continue;
                }

                $route = Route::getRoutes()->getByName($name);
                if ($route === null || ! in_array('GET', $route->methods(), true)) {
                    continue;
                }

                if (count($route->parameterNames()) > 0) {
                    continue;
                }

                $targets[$name] = route($name, absolute: false);
            }
        }

        foreach ([
            'transactions.create',
            'hospitals.create',
            'users.create',
            'factories.create',
            'roles.create',
            'parent-zones.index',
            'parent-zones.create',
            'tanks.index',
            'printers.index',
            'scales.index',
            'inverters.index',
            'feedback.mine',
            'feedback.create',
        ] as $name) {
            if (Route::has($name) && ! isset($targets[$name])) {
                $route = Route::getRoutes()->getByName($name);
                if ($route !== null && in_array('GET', $route->methods(), true) && count($route->parameterNames()) === 0) {
                    $targets[$name] = route($name, absolute: false);
                }
            }
        }

        $transactionId = Transaction::query()->value('id');
        if ($transactionId !== null) {
            if (Route::has('transactions.show')) {
                $targets['transactions.show'] = route('transactions.show', $transactionId, absolute: false);
            }
            if (Route::has('transactions.edit')) {
                $targets['transactions.edit'] = route('transactions.edit', $transactionId, absolute: false);
            }
        }

        $hospitalId = Hospital::query()->value('id');
        if ($hospitalId !== null && Route::has('hospitals.edit')) {
            $targets['hospitals.edit'] = route('hospitals.edit', $hospitalId, absolute: false);
        }

        $userId = User::query()->value('id');
        if ($userId !== null && Route::has('users.show')) {
            $targets['users.show'] = route('users.show', $userId, absolute: false);
        }

        $zoneId = ParentZone::query()->value('id');
        if ($zoneId !== null && Route::has('parent-zones.edit')) {
            $targets['parent-zones.edit'] = route('parent-zones.edit', $zoneId, absolute: false);
        }

        return $targets;
    }

    private function resolveAdminUser(): User
    {
        $existing = User::query()
            ->where('inactive', 0)
            ->whereHas('roles', fn ($q) => $q->whereIn('name', config('role_hierarchy.admin_role_names', ['Admin', 'System Admin'])))
            ->first();

        if ($existing !== null) {
            return $existing->load('roles');
        }

        $role = Role::query()->firstOrCreate(
            ['name' => 'Admin'],
            [
                'description' => 'smoke admin',
                'hierarchy_level' => 1,
                'inactive' => 0,
                'permissions' => [],
                'web_permissions' => [],
                'allow_web_login' => true,
                'allow_mobile_login' => true,
            ]
        );

        $user = User::query()->create([
            'email' => 'menu-smoke-admin@test.local',
            'password' => 'password',
            'uname' => 'menu_smoke_admin',
            'full_name' => 'Menu Smoke Admin',
            'user_code' => 'SMOKE01',
            'inactive' => 0,
        ]);
        $user->roles()->syncWithoutDetaching([$role->id]);

        return $user->fresh(['roles']);
    }
}
