@extends('admin::layouts.app')

@section('content')
    @php
        $isEdit = ! empty($page['id']);
        $initialStatus = old('status', $page['status'] ?? 'published');
        $initialStatus = in_array($initialStatus, ['published', 'draft'], true) ? $initialStatus : 'published';
        $templateOptions = array_values(is_array($templates ?? null) ? $templates : []);
        $initialTemplate = (string) old('template', $page['template'] ?? '');
        $templateKeys = array_column($templateOptions, 'key');
    @endphp

    <div
        x-data="{
            slugTouched: @js($isEdit),
            slugify(value) {
                return (value || '')
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            },
            onTitleInput(event) {
                if (@js($isEdit) || this.slugTouched) {
                    return;
                }

                if (this.$refs.slugInput) {
                    this.$refs.slugInput.value = this.slugify(event.target.value);
                }
            },
            prepareSubmit() {
                if (@js($isEdit) || !this.$refs.slugInput) {
                    return;
                }

                if (!this.$refs.slugInput.value.trim()) {
                    this.$refs.slugInput.value = this.slugify(this.$refs.titleInput ? this.$refs.titleInput.value : '');
                }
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
                <input type="hidden" name="locale" value="{{ $locale }}" />

                <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_16rem] xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <div class="space-y-4">
                        <x-ui.input
                            name="title"
                            x-ref="titleInput"
                            :label="trans_or('admin.pages.form.title', 'Title')"
                            :value="old('title', $page['title'] ?? '')"
                            maxlength="255"
                            required
                            @input="onTitleInput($event)"
                        />

                        <div>
                            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                {{ trans_or('admin.pages.form.content', 'Content') }}
                            </label>

                            <x-ui.rich-text-editor
                                id="page-content"
                                name="content"
                                :value="old('content', $page['content'] ?? '')"
                                media
                                :media-label="trans_or('admin.media.insertImage', 'Insert image')"
                            />

                            @if ($errors->first('content'))
                                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('content') }}</p>
                            @endif
                        </div>
                    </div>

                    <aside class="space-y-5">
                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                            <x-ui.input
                                name="slug"
                                x-ref="slugInput"
                                :label="trans_or('admin.pages.form.slug', 'Slug')"
                                :value="old('slug', $page['slug'] ?? '')"
                                maxlength="190"
                                required
                                @input="slugTouched = true"
                            />
                        </div>

                        <div class="rounded-xl border border-slate-200/70 bg-slate-50/40 p-4 dark:border-white/[0.06] dark:bg-white/[0.02]">
                            <label
                                for="field-description"
                                class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400"
                            >
                                {{ trans_or('admin.pages.form.description', 'Description') }}
                            </label>
                            <textarea
                                id="field-description"
                                name="description"
                                rows="3"
                                maxlength="500"
                                class="w-full rounded-xl border bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/60 dark:text-white {{ $errors->has('description') ? 'border-rose-500 focus:ring-rose-500' : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-white/[0.08]' }}"
                            >{{ old('description', $page['description'] ?? '') }}</textarea>
                            @if ($errors->first('description'))
                                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('description') }}</p>
                            @endif
                        </div>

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
