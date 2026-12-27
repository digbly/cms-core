<?php

namespace Digbly\Core\Blog\Http\Controllers\Concerns;

use Digbly\Core\Models\Language;
use Digbly\Core\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

trait SyncsTranslations
{
    /**
     * Upsert the submitted translations by locale and drop the site languages
     * that are no longer present in the payload. Translations of removed
     * languages are kept.
     *
     * Rich-text `content` is sanitized against an allowlist before storage so
     * stored markup cannot execute scripts when rendered publicly.
     *
     * @param  array<int, array<string, mixed>>  $translations
     */
    protected function syncTranslations(Model $model, array $translations): void
    {
        $sanitizer = app(HtmlSanitizer::class);
        $locales = [];

        foreach ($translations as $translation) {
            $locales[] = $translation['locale'];

            if (isset($translation['content']) && is_string($translation['content'])) {
                $translation['content'] = $sanitizer->sanitize($translation['content']);
            }

            $model->translations()->updateOrCreate(
                ['locale' => $translation['locale']],
                $translation
            );
        }

        $model->translations()
            ->whereIn('locale', array_diff(Language::formLocales(), $locales))
            ->delete();
    }
}
