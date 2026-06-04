<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RespondsWithMobileJsonTest extends TestCase
{
    public function test_mobile_json_response_injects_appver(): void
    {
        Cache::flush();
        DB::shouldReceive('selectOne')
            ->once()
            ->andReturn((object) ['version' => '9.9.9']);

        $stub = new class extends Controller
        {
            use RespondsWithMobileJson;

            public function run(): \Illuminate\Http\JsonResponse
            {
                return $this->mobileJsonResponse(['fnsuccess' => 'true', 'data' => []]);
            }
        };

        $json = $stub->run()->getData(true);
        $this->assertSame('9.9.9', $json['appver']);
        $this->assertSame('true', $json['fnsuccess']);
    }
}
