<?php

declare(strict_types=1);

namespace Tests\Feature\Ui;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Blade;
use Tests\Concerns\CreatesPreferenceSchema;
use Tests\TestCase;

final class AuthenticatedShellLayoutTest extends TestCase
{
    use CreatesPreferenceSchema;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPreferenceSchema();
    }

    public function test_extends_adapter_and_component_share_shell_markers(): void
    {
        $user = $this->makePreferenceUser([
            'full_name' => 'Shell Tester',
            'email' => 'shell@example.test',
        ]);
        // Avoid roles table during shell render (deploy composer + hasWebPermission).
        $user->setRelation('activeRoles', new EloquentCollection);
        $this->actingAs($user);

        $viaExtends = Blade::render(
            <<<'BLADE'
            @extends('layouts.app')
            @section('title', 'Extends Title')
            @section('content')
                <p id="extends-marker">extends-ok</p>
            @endsection
            BLADE
        );

        $viaComponent = Blade::render(
            <<<'BLADE'
            <x-layouts.app title="Component Title">
                <p id="component-marker">component-ok</p>
            </x-layouts.app>
            BLADE
        );

        foreach ([$viaExtends, $viaComponent] as $html) {
            $this->assertStringContainsString('id="sidebar"', $html);
            $this->assertStringContainsString('id="globalSearchInput"', $html);
            $this->assertStringContainsString('id="notificationToggle"', $html);
            $this->assertStringContainsString('x-data="adminShell"', $html);
            $this->assertStringContainsString('tes-nav-progress', $html);
        }

        $this->assertStringContainsString('extends-ok', $viaExtends);
        $this->assertStringContainsString('Extends Title', $viaExtends);
        $this->assertStringContainsString('component-ok', $viaComponent);
        $this->assertStringContainsString('Component Title', $viaComponent);
    }
}
