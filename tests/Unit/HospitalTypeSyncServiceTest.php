<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\HospitalType;
use App\Services\HospitalTypeSyncService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalTypeSyncServiceTest extends TestCase
{
    #[Test]
    public function resolve_type_name_from_hospital_type_id(): void
    {
        $hospital = new Hospital(['hospital_type_id' => 1]);
        $hospital->setRelation('hospitalType', new HospitalType(['type_name' => 'รัฐบาล']));

        $this->assertSame('รัฐบาล', app(HospitalTypeSyncService::class)->resolveTypeName($hospital));
    }

    #[Test]
    public function resolve_type_name_prefers_loaded_relation(): void
    {
        $hospital = new Hospital(['hospital_type' => 'เก่า']);
        $hospital->setRelation('hospitalType', new HospitalType([
            'type_name' => 'เอกชน',
        ]));

        $this->assertSame('เอกชน', app(HospitalTypeSyncService::class)->resolveTypeName($hospital));
    }
}
