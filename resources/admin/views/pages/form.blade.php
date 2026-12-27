@extends('admin::layouts.app')

@section('content')
    @php
        $isEdit = ! empty($page['id']);
        $initialStatus = old('status', $page['status'] ?? 'published');
        $initialStatus = in_array($initialStatus, ['published', 'draft'], true) ? $initialStatus : 'published';
        $templateOptions = array_values(is_array($templates ?? null) ? $templates : []);
        $initialTemplate = (string) old('template', $page['template'] ?? '');
        $templateKeys = array_column($templateOptions, 'key');

        $locales = array_values($locales ?? ['en', 'vi']) ?: ['en', 'vi'];
        $translationsByLocale = collect($page['translations'] ?? [])->keyBy('locale');
        // After a failed submit, a language missing from the old input was cleared
        // by the user, so the stored values must not come back.
        $hasOldTranslations = old('translations') !== null;
        $drafts = [];

        foreach ($locales as $locale) {
            $existing = $hasOldTranslations ? [] : $translationsByLocale->get($locale, []);

            foreach (['title', 'slug', 'content', 'description'] as $field) {
                $drafts[$locale][$field] = (string) old("translations.$locale.$field", $existing[$field] ?? '');
            }
        }

        $errorLocales = array_values(array_filter(
            $locales,
            fn (string $locale): bool => $errors->has("translations.$locale.*")
        ));
        $activeLocale = $errorLocales[0] ?? $locales[0];
    @endphp

    <div
        x-data="{
            activeLocale: @js($activeLocale),
            slugify(value) {
                return (value || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            },
            prepareSubmit() {
                this.$root.querySelectorAll('[data-locale-panel]').forEach((panel) => {
                    const title = panel.querySelector('[data-field=title]');
                    const slug = panel.querySelector('[data-field=slug]');

                    if (title && slug && !slug.value.trim()) {
                        slug.value = this.slugify(title.value);
                    }
                });
            },
        }"
    >
        <div class="mb-6 flex flex-col gap-3">
            <a href="{{ route('admin.pages.index') }}" class="w-fit">
                <x-ui.button variant="ghost" size="sm" icon="arrow-left" class="-ml-2">
                    {{ trans_or('admin.pages.form.back', 'Back to pages') }}
                </x-ui.button>
            </a>

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.pages.subtitle', 'Create and manage the pages used across your website.') }}</p>
            </div>
        </div>

        <x-ui.card class="p-5">
            <form
                method="POST"
                action="{{ $isEdit ? route('admin.pages.update', ['page' => $page['id']]) : route('admin.pages.store') }}"
                class="space-y-6"
                novalidate
                @submit="prepareSubmit()"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif
                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem] xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <div class="space-y-4">
                        <div>
                            <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                {{ trans_or('admin.pages.form.language', 'Language') }}
                            </span>
                            <div class="flex w-fit flex-wrap gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1 dark:border-white/[0.06] dark:bg-white/[0.04]">
                                @foreach ($locales as $locale)
                                    <button
                                        type="button"
                                        x-on:click="activeLocale = @js($locale)"
                                        class="rounded-lg px-3.5 py-1.5 text-xs font-medium uppercase transition-colors"
                                        :class="activeLocale === @js($locale)
                                            ? 'bg-white text-indigo-600 shadow-sm dark:bg-[#0F1626] dark:text-indigo-400'
                                            : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                                    >
                                        {{ $locale }}
                                        @if (in_array($locale, $errorLocales, true))
                                            <span class="text-rose-500">&bull;</span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        @foreach ($locales as $locale)
                            <div
                                data-locale-panel="{{ $locale }}"
                                x-show="activeLocale === @js($locale)"
                                @if ($activeLocale !== $locale) x-cloak @endif
                                x-data="{ slugTouched: @js($drafts[$locale]['slug'] !== '') }"
                                class="space-y-4"
                            >
                                @include('admin::pages.partials.locale-panel', [
                                    'locale' => $locale,
                                    'draft' => $drafts[$locale],
                                ])
                            </div>
                        @endforeach
                    </div>

                    <aside class="space-y-5">
                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                            <x-ui.select
                                name="status"
                                :label="trans_or('admin.pages.form.status', 'Status')"
                            >
                                <option value="published" @selected($initialStatus === 'published')>{{ trans_or('admin.pages.status.published', 'Published') }}</option>
                                <option value="draft" @selected($initialStatus === 'draft')>{{ trans_or('admin.pages.status.draft', 'Draft') }}</option>
                            </x-ui.select>
                        </div>

                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                            <x-ui.select
                                name="template"
                                :label="trans_or('admin.pages.form.template', 'Template')"
                            >
                                <option value="">{{ trans_or('admin.pages.form.templateNone', '— No template —') }}</option>
                                @if ($initialTemplate !== '' && ! in_array($initialTemplate, $templateKeys, true))
                                    <option value="{{ $initialTemplate }}" selected>{{ $initialTemplate }}</option>
                                @endif
                                @foreach ($templateOptions as $templateOption)
                                    <option value="{{ $templateOption['key'] }}" @selected($initialTemplate === $templateOption['key'])>{{ $templateOption['label'] }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>
                        @do_action('admin.pages.form.sidebar', $page ?? null)
                    </aside>
                </div>

                @do_action('admin.pages.form', $page ?? null)

                <div class="flex justify-end gap-3 pt-2">
                    <x-ui.button variant="outline" :href="route('admin.pages.index')">
                        {{ trans_or('admin.pages.form.cancel', 'Cancel') }}
                    </x-ui.button>
                    <x-ui.button type="submit">
                        {{ $isEdit ? trans_or('admin.pages.form.save', 'Save changes') : trans_or('admin.pages.form.create', 'Create page') }}
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
