<?php

namespace App\Http\Controllers\Concerns;

use App\Support\HospitalTypeFormRules;

trait ValidatesHospitalTypeName
{
    /**
     * @return array<string, mixed>
     */
    protected function hospitalTypeNameRules(?int $ignoreId = null): array
    {
        return HospitalTypeFormRules::name($ignoreId);
    }

    /**
     * @return array<string, string>
     */
    protected function hospitalTypeNameMessages(): array
    {
        return HospitalTypeFormRules::messages();
    }
}
