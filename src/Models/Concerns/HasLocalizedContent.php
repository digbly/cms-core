<?php

namespace Digbly\Core\Models\Concerns;

use Digbly\Core\Models\Language;
use Illuminate\Support\Arr;

/**
 * Localized content for builder items (page blocks, sidebar widgets).
 *
 * The `data` column holds the default language plus every language-independent
 * setting. The translation rows hold the label and the translatable keys of
 * `data` per language.
 */
trait HasLocalizedContent
{
    /**
     * Translatable keys of `data` when a definition declares none.
     */
    public const DEFAULT_TRANSLATABLE = ['title', 'description'];

    /**
     * The item data with the translated values of a locale applied. Blank
     * translations fall back to the default language.
     *
     * @param  list<string>  $keys  Translatable keys of `data`.
     * @return array<string, mixed>
     */
    public function localizedData(array $keys, ?string $locale = null): array
    {
        $data = is_array($this->data) ? $this->data : [];
        $fields = Arr::only($this->contentTranslation($locale ?? app()->getLocale())?->fields ?? [], $keys);

        return array_merge($data, array_filter($fields, fn (mixed $value): bool => filled($value)));
    }

    public function localizedLabel(?string $locale = null): ?string
    {
        return $this->contentTranslation($locale ?? app()->getLocale())?->label
            ?: $this->contentTranslation(Language::default())?->label;
    }

    /**
     * The values edited in the admin builders: the default language at the top
     * level and the other languages under `translations`.
     *
     * @param  list<string>  $keys
     * @return array{label: string|null, data: array<string, mixed>, translations: array<string, array{label: string|null, fields: array<string, mixed>}>}
     */
    public function editableContent(array $keys): array
    {
        $default = Language::default();
        $translations = [];

        foreach ($this->translations as $translation) {
            if ($translation->locale !== $default) {
                $translations[$translation->locale] = [
                    'label' => $translation->label,
                    'fields' => Arr::only($translation->fields ?? [], $keys),
                ];
            }
        }

        return [
            'label' => $this->localizedLabel($default) ?: $this->translations->first()?->label,
            'data' => $this->localizedData($keys, $default),
            'translations' => $translations,
        ];
    }

    /**
     * Apply a builder submission to the item. The caller saves the model.
     *
     * With a `translations` key the top-level `label` and `data` belong to the
     * default language. Without it they belong to `$locale`, and a non-default
     * locale never overwrites the default language text.
     *
     * @param  array<string, mixed>  $content
     * @param  list<string>  $keys
     */
    public function fillContent(array $content, array $keys, string $locale, ?string $defaultLabel = null): void
    {
        $default = Language::default();
        $data = is_array($content['data'] ?? null) ? $content['data'] : [];
        $translations = is_array($content['translations'] ?? null) ? $content['translations'] : null;

        if ($translations === null && $locale !== $default) {
            $this->data = $this->exists
                ? array_merge(Arr::except($data, $keys), Arr::only($this->data ?? [], $keys))
                : $data;

            $this->fillContentTranslation($locale, [
                'label' => $content['label'] ?? $defaultLabel,
                'fields' => Arr::only($data, $keys),
            ]);

            return;
        }

        $this->data = $data;
        $this->fillContentTranslation($default, [
            'label' => $content['label'] ?? $defaultLabel,
            'fields' => Arr::only($data, $keys),
        ]);

        foreach (Arr::only($translations ?? [], Language::formLocales()) as $code => $translation) {
            if ($code === $default || ! is_array($translation)) {
                continue;
            }

            if (array_key_exists('fields', $translation)) {
                $translation['fields'] = array_filter(
                    Arr::only((array) $translation['fields'], $keys),
                    fn (mixed $value): bool => filled($value)
                );
            }

            // Do not create a row for a language nothing was typed in.
            if ($this->contentTranslation($code) === null
                && blank($translation['label'] ?? null)
                && blank($translation['fields'] ?? null)) {
                continue;
            }

            $this->fillContentTranslation($code, $translation);
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    protected function fillContentTranslation(string $locale, array $values): void
    {
        $translation = $this->translateOrNew($locale);

        if (array_key_exists('label', $values)) {
            $translation->label = is_string($values['label']) ? $values['label'] : null;
        }

        if (array_key_exists('fields', $values)) {
            $translation->fields = $values['fields'];
        }
    }

    protected function contentTranslation(string $locale): mixed
    {
        // An unsaved item has no stored translations to query.
        if (! $this->exists && ! $this->relationLoaded('translations')) {
            return null;
        }

        return $this->translate($locale, false);
    }
}
