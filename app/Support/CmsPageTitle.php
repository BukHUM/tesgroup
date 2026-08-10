<?php

namespace App\Support;

use Filament\Pages\BasePage;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Livewire;
use ReflectionClass;

final class CmsPageTitle
{
    public static function current(): string
    {
        $livewire = Livewire::current();

        if ($livewire instanceof BasePage) {
            return self::stringify($livewire->getHeading());
        }

        $controller = request()->route()?->getControllerClass();

        if (! is_string($controller) || ! is_subclass_of($controller, BasePage::class)) {
            return '';
        }

        // Prefer a mounted Livewire component instance when available (resource pages, etc.).
        if ($livewire && is_a($livewire, $controller)) {
            return self::stringify($livewire->getHeading());
        }

        return self::titleFromPageClass($controller);
    }

    /**
     * @param  class-string<BasePage>  $class
     */
    private static function titleFromPageClass(string $class): string
    {
        try {
            $reflection = new ReflectionClass($class);

            if ($reflection->hasProperty('title')) {
                $property = $reflection->getProperty('title');
                $property->setAccessible(true);
                $staticTitle = $property->getValue();

                if (filled($staticTitle)) {
                    return self::stringify($staticTitle);
                }
            }
        } catch (\Throwable) {
            // Fall through to navigation label / class basename.
        }

        if (is_subclass_of($class, Page::class) && method_exists($class, 'getNavigationLabel')) {
            $label = $class::getNavigationLabel();
            if (filled($label)) {
                return self::stringify($label);
            }
        }

        return self::stringify((string) str(class_basename($class))
            ->kebab()
            ->replace('-', ' ')
            ->title());
    }

    private static function stringify(mixed $value): string
    {
        if ($value instanceof Htmlable) {
            return trim(strip_tags($value->toHtml()));
        }

        return trim(strip_tags((string) $value));
    }
}
