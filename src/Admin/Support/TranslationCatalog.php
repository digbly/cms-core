<?php

namespace Digbly\Core\Admin\Support;

use Digbly\Core\Support\AdminTranslations;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * The translation strings shipped in language files, which the database lines
 * can override. Only non-namespaced files are listed because the database
 * loader does not apply to namespaced translations.
 */
class TranslationCatalog
{
    /**
     * The group of the JSON translation files.
     */
    public const JSON_GROUP = '*';

    public function __construct(
        protected AdminTranslations $translations
    ) {
        //
    }

    /**
     * @return list<string>
     */
    public function groups(): array
    {
        $groups = [];

        foreach ($this->directories() as $directory) {
            foreach (File::directories($directory) as $localeDirectory) {
                if (basename($localeDirectory) === 'vendor') {
                    continue;
                }

                foreach (File::glob($localeDirectory.'/*.php') as $file) {
                    $groups[] = basename($file, '.php');
                }
            }

            if (File::glob($directory.'/*.json') !== []) {
                $groups[] = self::JSON_GROUP;
            }
        }

        $groups = array_values(array_unique($groups));
        sort($groups);

        return $groups;
    }

    /**
     * The file strings of a group in one locale, keyed by dotted key.
     * Application files win over the ones shipped by the core.
     *
     * @return array<string, string>
     */
    public function lines(string $group, string $locale): array
    {
        $lines = [];

        foreach ($this->directories() as $directory) {
            $lines = array_replace($lines, $this->read($directory, $group, $locale));
        }

        return $lines;
    }

    /**
     * Every key of a group with its text in the fallback locale (or the locale
     * itself when the fallback does not have it), used as the reference.
     *
     * @return array<string, string>
     */
    public function reference(string $group, string $locale): array
    {
        $reference = array_replace(
            $this->lines($group, $locale),
            $this->lines($group, (string) config('translatable.fallback_locale', 'en'))
        );

        ksort($reference);

        return $reference;
    }

    /**
     * @return array<string, string>
     */
    protected function read(string $directory, string $group, string $locale): array
    {
        if ($group === self::JSON_GROUP) {
            $file = "{$directory}/{$locale}.json";
            $lines = File::exists($file) ? (array) json_decode(File::get($file), true) : [];
        } else {
            $file = "{$directory}/{$locale}/{$group}.php";
            $lines = File::exists($file) ? Arr::dot((array) File::getRequire($file)) : [];
        }

        return array_filter($lines, 'is_string');
    }

    /**
     * Language directories in loading order: later ones override earlier ones.
     *
     * @return list<string>
     */
    protected function directories(): array
    {
        $namespaced = app('translation.loader')->namespaces();

        $directories = collect(array_keys($this->translations->namespaces()))
            ->reject(fn (string $namespace): bool => array_key_exists($namespace, $namespaced))
            ->map(fn (string $namespace): ?string => $this->translations->path($namespace))
            ->filter()
            ->push(lang_path());

        return $directories
            ->filter(fn (string $directory): bool => File::isDirectory($directory))
            ->values()
            ->all();
    }
}
