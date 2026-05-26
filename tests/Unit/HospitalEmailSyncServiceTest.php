<?php

namespace Tests\Unit;

use App\Models\Hospital;
use App\Models\HospitalEmail;
use App\Services\HospitalEmailSyncService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HospitalEmailSyncServiceTest extends TestCase
{
    #[Test]
    public function resolve_primary_from_junction_relation(): void
    {
        $hospital = new Hospital();
        $hospital->id = 1;
        $hospital->setRelation('emails', collect([
            new HospitalEmail([
                'email' => 'primary@hos.test',
                'label' => HospitalEmail::LABEL_PRIMARY,
                'is_primary' => 1,
                'inactive' => 0,
            ]),
        ]));

        $this->assertSame(
            'primary@hos.test',
            app(HospitalEmailSyncService::class)->resolvePrimaryEmail($hospital),
        );
    }

    #[Test]
    public function hospital_virtual_email_attribute_reads_from_junction(): void
    {
        $hospital = new Hospital();
        $hospital->id = 1;
        $hospital->setRelation('emails', collect([
            new HospitalEmail([
                'email' => 'legacy@hos.test',
                'label' => HospitalEmail::LABEL_PRIMARY,
                'is_primary' => 1,
                'inactive' => 0,
            ]),
        ]));

        $this->assertSame('legacy@hos.test', $hospital->email011);
    }
}
