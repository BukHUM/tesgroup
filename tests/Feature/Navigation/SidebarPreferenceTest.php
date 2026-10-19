<?php

declare(strict_types=1);

namespace Tests\Feature\Navigation;

use App\Support\Navigation;
use App\Support\UserPreferences;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesPreferenceSchema;
use Tests\TestCase;

final class SidebarPreferenceTest extends TestCase
{
    use CreatesPreferenceSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPreferenceSchema();
    }

    /** @return list<string> */
    private function navGroupKeys(): array
    {
        return Navigation::groupKeys();
    }

    public function test_guest_cannot_save_sidebar_state(): void
    {
        $this->patchJson(route('preferences.sidebar.update'), ['expanded' => [], 'collapsed' => false])
            ->assertUnauthorized();
    }

    public function test_groups_are_collapsed_by_default(): void
    {
        $this->actingAs($this->makePreferenceUser());

        $this->assertSame([], app(UserPreferences::class)->get(Navigation::PREFERENCE_KEY, []));
        $this->assertFalse(app(Navigation::class)->isCollapsed());
    }

    public function test_state_is_saved_and_restored_after_a_new_login(): void
    {
        $user = $this->makePreferenceUser();
        $group = $this->navGroupKeys()[0];

        $this->actingAs($user)
            ->patchJson(route('preferences.sidebar.update'), ['expanded' => [$group], 'collapsed' => true])
            ->assertNoContent();

        $this->app->forgetScopedInstances();
        $this->actingAs($user);

        $this->assertSame(['expanded' => [$group], 'collapsed' => true], app(UserPreferences::class)->get(Navigation::PREFERENCE_KEY));
        $this->assertTrue(app(Navigation::class)->isCollapsed());
    }

    public function test_each_user_only_sees_their_own_state(): void
    {
        $alice = $this->makePreferenceUser();
        $bob = $this->makePreferenceUser();

        $this->actingAs($alice)
            ->patchJson(route('preferences.sidebar.update'), ['expanded' => [$this->navGroupKeys()[0]], 'collapsed' => true])
            ->assertNoContent();

        $this->app->forgetScopedInstances();
        $this->actingAs($bob);

        $this->assertNull(app(UserPreferences::class)->get(Navigation::PREFERENCE_KEY));
        $this->assertFalse(app(Navigation::class)->isCollapsed());
    }

    public function test_unknown_group_keys_are_rejected(): void
    {
        $this->actingAs($this->makePreferenceUser())
            ->patchJson(route('preferences.sidebar.update'), ['expanded' => ['<script>'], 'collapsed' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expanded.0');
    }

    public function test_only_one_expanded_group_is_allowed(): void
    {
        $keys = $this->navGroupKeys();
        $this->assertGreaterThanOrEqual(2, count($keys));

        $this->actingAs($this->makePreferenceUser())
            ->patchJson(route('preferences.sidebar.update'), ['expanded' => array_slice($keys, 0, 2), 'collapsed' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('expanded');
    }

    public function test_preferences_are_loaded_with_a_single_query_per_request(): void
    {
        $this->actingAs($this->makePreferenceUser());
        $preferences = app(UserPreferences::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $preferences->get(Navigation::PREFERENCE_KEY);
        $preferences->get('panels');
        $preferences->get(Navigation::PREFERENCE_KEY);

        $this->assertCount(1, DB::getQueryLog());
    }
}
