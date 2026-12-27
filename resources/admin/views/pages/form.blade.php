@extends('admin::layouts.app')

@section('content')
    @php
        $isEdit = ! empty($page['id']);
        $initialStatus = old('status', $page['status'] ?? 'published');
        $initialStatus = in_array($initialStatus, ['published', 'draft'], true) ? $initialStatus : 'published';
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
                class="space-y-4"
                novalidate
                @submit="prepareSubmit()"
            >
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif
                <input type="hidden" name="locale" value="{{ $locale }}" />

                <x-ui.input
                    name="title"
                    x-ref="titleInput"
                    :label="trans_or('admin.pages.form.title', 'Title')"
                    :value="old('title', $page['title'] ?? '')"
                    maxlength="255"
                    required
                    @input="onTitleInput($event)"
                />

                <x-ui.input
                    name="slug"
                    x-ref="slugInput"
                    :label="trans_or('admin.pages.form.slug', 'Slug')"
                    :value="old('slug', $page['slug'] ?? '')"
                    maxlength="190"
                    required
                    @input="slugTouched = true"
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

                <x-ui.input
                    name="description"
                    :label="trans_or('admin.pages.form.description', 'Description')"
                    :value="old('description', $page['description'] ?? '')"
                    maxlength="500"
                />

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.select
                        name="status"
                        :label="trans_or('admin.pages.form.status', 'Status')"
                    >
                        <option value="published" @selected($initialStatus === 'published')>{{ trans_or('admin.pages.status.published', 'Published') }}</option>
                        <option value="draft" @selected($initialStatus === 'draft')>{{ trans_or('admin.pages.status.draft', 'Draft') }}</option>
                    </x-ui.select>

                    <x-ui.input
                        name="template"
                        :label="trans_or('admin.pages.form.template', 'Template')"
                        :value="old('template', $page['template'] ?? '')"
                        placeholder="landing"
                        maxlength="100"
                    />
                </div>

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
