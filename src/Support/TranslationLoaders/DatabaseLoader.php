<?php

namespace Digbly\Core\Support\TranslationLoaders;

use Illuminate\Database\QueryException;
use PDOException;
use Spatie\TranslationLoader\TranslationLoaders\Db;

/**
 * Treats an unavailable database or missing translation table as empty
 * database translations, so file based translations (including the installer)
 * still work before the database has been configured.
 */
class DatabaseLoader extends Db
{
    public function loadTranslations(string $locale, string $group): array
    {
        try {
            return parent::loadTranslations($locale, $group);
        } catch (QueryException|PDOException|\InvalidArgumentException) {
            return [];
        }
    }
}
