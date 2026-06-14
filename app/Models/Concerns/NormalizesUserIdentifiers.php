<?php

namespace App\Models\Concerns;

use App\Support\UserIdentifierNormalizer;

trait NormalizesUserIdentifiers
{
    public function setUnameAttribute(mixed $value): void
    {
        $this->attributes['uname'] = UserIdentifierNormalizer::uname(is_string($value) ? $value : (string) $value);
    }

    public function setUserCodeAttribute(mixed $value): void
    {
        $this->attributes['user_code'] = UserIdentifierNormalizer::userCode(
            is_string($value) || $value === null ? $value : (string) $value
        );
    }
}
