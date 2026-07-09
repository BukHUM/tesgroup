<?php

namespace Tests\Unit;

use App\Support\GeoMaps;
use Tests\TestCase;

class GeoMapsTest extends TestCase
{
    public function test_location_payload_builds_google_maps_url(): void
    {
        $location = GeoMaps::locationPayload('13.7563', '100.5018');

        $this->assertNotNull($location);
        $this->assertSame(13.7563, $location['lat']);
        $this->assertSame(100.5018, $location['lng']);
        $this->assertSame('13.75630, 100.50180', $location['label']);
        $this->assertStringContainsString('https://www.google.com/maps?q=', $location['maps_url']);
    }

    public function test_from_input_accepts_lat_lng_aliases(): void
    {
        $pair = GeoMaps::fromInput([
            'latitude' => '13.1',
            'longitude' => '100.2',
        ]);

        $this->assertSame(13.1, $pair['lat']);
        $this->assertSame(100.2, $pair['lng']);
    }
}
