<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\EquipmentFormFieldClasses;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

final class EquipmentFormFieldClassesPartialTest extends TestCase
{
    public function test_tokens_include_core_keys(): void
    {
        $tokens = EquipmentFormFieldClasses::tokens();

        $this->assertArrayHasKey('fc', $tokens);
        $this->assertArrayHasKey('fl', $tokens);
        $this->assertArrayHasKey('fe', $tokens);
        $this->assertStringContainsString('rounded-lg', $tokens['fc']);
        $this->assertStringContainsString('uppercase', $tokens['fl']);
    }

    public function test_extract_in_blade_exposes_fc(): void
    {
        $probe = Blade::render(
            <<<'BLADE'
@php extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP); @endphp
{{ $fc }}
BLADE
        );

        $this->assertStringContainsString('rounded-lg', $probe);
    }

    public function test_vehicle_form_content_renders_without_undefined_fc(): void
    {
        $car = new class
        {
            public $id = 1;

            public $car_no = 'กข-1';

            public $brand = null;

            public $model = null;

            public $note = null;

            public $qrcode = null;

            public $mile_number = null;

            public $gen_lot = null;

            public $inactive = 0;

            public $buy_id = null;

            public $parentZones;

            public function __construct()
            {
                $this->parentZones = collect();
            }
        };

        View::share('errors', new ViewErrorBag);

        $html = view('vehicles.partials.form-content', [
            'car' => $car,
            'routeZones' => collect(),
            'selectedRouteZoneIds' => [],
            'cancelUrl' => '/vehicles',
        ])->render();

        $this->assertStringContainsString('section-vehicle-general', $html);
        $this->assertStringContainsString('name="car_no"', $html);
        $this->assertStringContainsString('name="note"', $html);
        $this->assertStringContainsString('focus:ring-2', $html);
    }
}
