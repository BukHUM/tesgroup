<?php

declare(strict_types=1);

namespace App\Models\Concerns;

/**
 * Safe attribute reads when a model was loaded with a partial select()
 * under Model::shouldBeStrict() (preventAccessingMissingAttributes).
 */
trait ReadsPartialAttributes
{
    /**
     * @param  mixed  $default  Returned when the column was not selected
     */
    protected function attributeIfLoaded(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, $this->getAttributes())) {
            return $default;
        }

        return $this->attributes[$key] ?? $default;
    }

    protected function hasAttributeLoaded(string $key): bool
    {
        return array_key_exists($key, $this->getAttributes());
    }
}
