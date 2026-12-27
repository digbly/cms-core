<?php

namespace Digbly\Core\Admin\Http\Requests\Admin;

use Digbly\Core\Blog\Http\Requests\Admin\Concerns\ValidatesTranslations;
use Digbly\Core\Enums\PageStatus;
use Digbly\Core\Models\Language;
use Digbly\Core\Models\Pages\Page;
use Digbly\Core\Models\Pages\PageTranslation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: __CLASS__,
    required: ['translations'],
    properties: [
        new OA\Property(
            property: 'translations',
            type: 'object',
            description: 'Translations keyed by locale. The default language is required.',
            additionalProperties: new OA\AdditionalProperties(
                required: ['title', 'slug'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', example: 'About us'),
                    new OA\Property(property: 'slug', type: 'string', example: 'about-us'),
                    new OA\Property(property: 'content', type: 'string', nullable: true),
                    new OA\Property(property: 'description', type: 'string', nullable: true),
                ]
            )
        ),
        new OA\Property(property: 'status', type: 'string', enum: ['published', 'draft'], example: 'published'),
        new OA\Property(property: 'template', type: 'string', nullable: true, example: 'landing'),
    ]
)]
class PageRequest extends FormRequest
{
    use ValidatesTranslations;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Page|null $page */
        $page = $this->route('page');
        $default = $this->defaultLocale();
        $slugRule = $this->uniqueSlugRule(PageTranslation::class, 'page_id', $page?->id);

        return apply_filters('page.rules', [
            'translations' => ['required', 'array'],
            'translations.*.locale' => ['required', 'string', 'max:10'],
            'translations.*.title' => ['required', 'string', 'max:255'],
            'translations.*.slug' => ['required', 'string', 'max:190', 'distinct', $slugRule],
            'translations.*.content' => ['nullable', 'string'],
            'translations.*.description' => ['nullable', 'string', 'max:500'],
            // The default language must survive the removal of blank translations.
            "translations.$default.title" => ['required'],
            "translations.$default.slug" => ['required'],
            'status' => ['nullable', Rule::enum(PageStatus::class)],
            'template' => ['nullable', 'string', 'max:100'],
        ], $page);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];
        $locales = array_unique([
            $this->defaultLocale(),
            ...array_keys((array) $this->input('translations')),
        ]);

        foreach ($locales as $locale) {
            foreach (['title', 'slug', 'content', 'description'] as $field) {
                $attributes["translations.$locale.$field"] = sprintf(
                    '%s (%s)',
                    trans_or("admin.pages.form.$field", ucfirst($field)),
                    strtoupper((string) $locale)
                );
            }
        }

        return $attributes;
    }

    /**
     * Drop the languages left completely blank and take each locale from its key.
     */
    protected function prepareForValidation(): void
    {
        $translations = $this->input('translations');

        if (! is_array($translations)) {
            return;
        }

        $this->merge([
            'translations' => collect($translations)
                ->reject(fn (mixed $translation): bool => is_array($translation)
                    && blank($translation['title'] ?? null)
                    && blank($translation['slug'] ?? null)
                    && blank($translation['content'] ?? null)
                    && blank($translation['description'] ?? null))
                ->map(fn (mixed $translation, int|string $locale): mixed => is_array($translation)
                    ? ['locale' => (string) $locale] + $translation
                    : $translation)
                ->all(),
        ]);
    }

    protected function defaultLocale(): string
    {
        return Language::tabCodes()[0] ?? 'en';
    }
}
