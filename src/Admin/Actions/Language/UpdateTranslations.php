<?php

namespace Digbly\Core\Admin\Actions\Language;

use Digbly\Core\Admin\Support\TranslationCatalog;
use Digbly\Core\Models\LanguageLine;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Stores the edited strings of one group and locale as database overrides. A
 * blank value, or one equal to the file text, removes the override.
 */
class UpdateTranslations
{
    public function __construct(
        protected TranslationCatalog $catalog
    ) {
        //
    }

    /**
     * Keys that are not part of the language files are ignored.
     *
     * @param  array<int, array{key: string, value?: string|null}>  $lines
     */
    public function handle(string $group, string $locale, array $lines): void
    {
        $known = $this->catalog->reference($group, $locale);
        $files = $this->catalog->lines($group, $locale);

        DB::transaction(function () use ($group, $locale, $lines, $known, $files): void {
            foreach ($lines as $line) {
                $key = $line['key'];

                if (! array_key_exists($key, $known)) {
                    continue;
                }

                $value = $this->normalize((string) ($line['value'] ?? ''));
                $isOverride = $value !== '' && $value !== $this->normalize($files[$key] ?? '');

                $this->store($group, $key, $locale, $isOverride ? $value : null);
            }
        });

        Cache::forget(LanguageLine::getCacheKey($group, $locale));
    }

    protected function store(string $group, string $key, string $locale, ?string $value): void
    {
        $line = LanguageLine::query()->where('group', $group)->where('key', $key)->first();

        if ($value !== null) {
            $line ??= new LanguageLine(['group' => $group, 'key' => $key, 'text' => []]);
            $line->setTranslation($locale, $value)->save();

            return;
        }

        if ($line === null || ! array_key_exists($locale, $line->text)) {
            return;
        }

        $text = $line->text;
        unset($text[$locale]);

        if ($text === []) {
            $line->delete();

            return;
        }

        $line->text = $text;
        $line->save();
    }

    protected function normalize(string $value): string
    {
        return trim(str_replace("\r\n", "\n", $value));
    }
}
