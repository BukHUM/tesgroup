<?php

namespace Tests\Unit;

use App\Services\AppSettingService;
use App\Services\HospitalCoordinateScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HospitalCoordinateScheduleServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Schema::dropIfExists('tb_app_settings');
        Schema::create('tb_app_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('tb_app_settings');
        parent::tearDown();
    }

    public function test_defaults_target_missing_address(): void
    {
        $service = new HospitalCoordinateScheduleService(new AppSettingService);
        $settings = $service->get();

        $this->assertFalse($settings['enabled']);
        $this->assertSame('missing_address', $settings['target']);
        $this->assertFalse($settings['include_inactive']);
        $this->assertSame(['03:00', '11:00', '19:00'], $settings['times']);
    }

    public function test_normalize_times_deduplicates_and_sorts(): void
    {
        $service = new HospitalCoordinateScheduleService(new AppSettingService);

        $times = $service->normalizeTimes(['19:00', '3:00', '19:00', 'invalid', '11:30']);

        $this->assertSame(['03:00', '11:30', '19:00'], $times);

        $compact = $service->normalizeTimes(['0900', '17:30', '9:15']);

        $this->assertSame(['09:00', '09:15', '17:30'], $compact);
    }

    public function test_should_run_now_only_at_configured_slot(): void
    {
        $appSettings = new AppSettingService;
        $service = new HospitalCoordinateScheduleService($appSettings);

        $service->save([
            'enabled' => true,
            'times' => ['09:15', '14:00'],
            'target' => 'missing_address',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-06-02 09:14:00', config('app.timezone')));
        $this->assertFalse($service->shouldRunNow());

        Carbon::setTestNow(Carbon::parse('2026-06-02 09:15:00', config('app.timezone')));
        $this->assertTrue($service->shouldRunNow());

        Carbon::setTestNow(Carbon::parse('2026-06-02 09:15:30', config('app.timezone')));
        $this->assertFalse($service->shouldRunNow());

        Carbon::setTestNow();
    }

    public function test_artisan_options_use_target(): void
    {
        $service = new HospitalCoordinateScheduleService(new AppSettingService);
        $service->save([
            'enabled' => true,
            'times' => ['08:00'],
            'limit_per_run' => 25,
            'max_calls' => 20,
            'sleep_ms' => 400,
            'target' => 'missing_address',
            'include_inactive' => false,
        ]);

        $options = $service->artisanOptions();

        $this->assertTrue($options['--execute']);
        $this->assertSame('missing_address', $options['--target']);
        $this->assertSame(25, $options['--limit']);
        $this->assertArrayNotHasKey('--overwrite', $options);
        $this->assertArrayNotHasKey('--include-inactive', $options);
    }

    public function test_legacy_overwrite_maps_to_overwrite_all_target(): void
    {
        $service = new HospitalCoordinateScheduleService(new AppSettingService);
        $service->save([
            'enabled' => true,
            'times' => ['08:00'],
            'overwrite' => true,
        ]);

        $this->assertSame('overwrite_all', $service->get()['target']);
    }
}
