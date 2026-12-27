<?php

namespace Digbly\Core\Admin\Support;

/**
 * The ISO languages that can be added to the site.
 */
class LanguageCatalog
{
    /**
     * The narrowest `locale` column of the translation tables.
     */
    public const MAX_CODE_LENGTH = 5;

    /**
     * @return array<string, string> Language names keyed by code, sorted by name.
     */
    public function options(): array
    {
        return collect(config('locales', []))
            ->filter(fn (array $locale, string $code): bool => strlen($code) <= self::MAX_CODE_LENGTH)
            ->map(fn (array $locale): string => $locale['name'])
            ->sort()
            ->all();
    }
}
