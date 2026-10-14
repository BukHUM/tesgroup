<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use App\Models\User;
use App\Support\PanelState;
use App\Support\TabSelection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Concerns\CreatesPreferenceSchema;
use Tests\TestCase;

final class PanelPreferenceTest extends TestCase
{
    use CreatesPreferenceSchema;

    private const KEY = 'settings.integrations.line';

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPreferenceSchema();
    }

    private function save(string $key, bool $expanded)
    {
        return $this->patchJson(route('preferences.panels.update'), ['key' => $key, 'expanded' => $expanded]);
    }

    private function freshRequest(User $user): PanelState
    {
        $this->app->forgetScopedInstances();
        $this->actingAs($user);

        return app(PanelState::class);
    }

    public function test_guest_cannot_save_panel_state(): void
    {
        $this->save(self::KEY, true)->assertUnauthorized();
    }

    public function test_panels_are_collapsed_by_default(): void
    {
        $this->actingAs($this->makePreferenceUser());

        $this->assertFalse(app(PanelState::class)->isOpen(self::KEY));
        $this->assertStringContainsString('aria-expanded="false"', $this->renderPanel());
    }

    public function test_expanded_state_is_remembered_after_a_new_login_and_can_be_collapsed_again(): void
    {
        $user = $this->makePreferenceUser();

        $this->actingAs($user);
        $this->save(self::KEY, true)->assertNoContent();
        $this->assertTrue($this->freshRequest($user)->isOpen(self::KEY));
        $this->assertStringContainsString('aria-expanded="true"', $this->renderPanel());

        $this->save(self::KEY, false)->assertNoContent();
        $this->assertFalse($this->freshRequest($user)->isOpen(self::KEY));
    }

    public function test_each_user_has_their_own_panel_state(): void
    {
        $alice = $this->makePreferenceUser();
        $bob = $this->makePreferenceUser();

        $this->actingAs($alice);
        $this->save(self::KEY, true)->assertNoContent();

        $this->assertFalse($this->freshRequest($bob)->isOpen(self::KEY));
    }

    public function test_invalid_panel_keys_are_rejected(): void
    {
        $this->actingAs($this->makePreferenceUser());

        foreach (['', 'Settings.Line', '<script>', 'a..b', str_repeat('a', 101)] as $key) {
            $this->save($key, true)->assertUnprocessable();
        }
    }

    public function test_a_panel_with_validation_errors_opens_automatically(): void
    {
        $this->actingAs($this->makePreferenceUser());
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['line_channel_id' => ['จำเป็นต้องกรอก']]));
        $this->withSession(['errors' => $errors]);

        $html = Blade::render('<x-ui.panel key="'.self::KEY.'" title="LINE" :fields="[\'line_channel_id\']">body</x-ui.panel>');

        $this->assertStringContainsString('aria-expanded="true"', $html);
    }

    public function test_tab_selection_is_whitelisted(): void
    {
        $tabs = ['general' => 'ทั่วไป', 'security' => 'ความปลอดภัย'];

        $this->assertSame('security', TabSelection::resolve($tabs, 'security'));
        $this->assertSame('general', TabSelection::resolve($tabs, 'unknown'));
        $this->assertSame('general', TabSelection::resolve($tabs, ['security']));
        $this->assertSame('general', TabSelection::resolve($tabs, null));
    }

    private function renderPanel(): string
    {
        return Blade::render('<x-ui.panel key="'.self::KEY.'" title="LINE Messaging API">body</x-ui.panel>');
    }
}
