<?php

namespace Digbly\Core\Models;

use Spatie\TranslationLoader\LanguageLine as BaseLanguageLine;

class LanguageLine extends BaseLanguageLine
{
    /**
     * Only the requested locale overrides the language files. The package falls
     * back to another locale, which would replace the file text of this one.
     */
    public function getTranslation(string $locale): ?string
    {
        return $this->text[$locale] ?? null;
    }
}
