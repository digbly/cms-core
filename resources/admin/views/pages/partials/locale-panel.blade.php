@php
    $fieldPrefix = "translations[$locale]";
    $descriptionId = 'field-translations-'.$locale.'-description';
    $hasDescriptionError = $errors->has("translations.$locale.description");
@endphp

<x-ui.input
    name="{{ $fieldPrefix }}[title]"
    :label="trans_or('admin.pages.form.title', 'Title')"
    :value="$draft['title']"
    maxlength="255"
    data-field="title"
    @input="if (! slugTouched) $refs.slug.value = slugify($event.target.value)"
/>

<x-ui.input
    name="{{ $fieldPrefix }}[slug]"
    x-ref="slug"
    :label="trans_or('admin.pages.form.slug', 'Slug')"
    :value="$draft['slug']"
    maxlength="190"
    data-field="slug"
    @input="slugTouched = true"
/>

<div>
    <label for="{{ $descriptionId }}" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
        {{ trans_or('admin.pages.form.description', 'Description') }}
    </label>
    <textarea
        id="{{ $descriptionId }}"
        name="{{ $fieldPrefix }}[description]"
        rows="2"
        maxlength="500"
        class="w-full rounded-xl border bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:outline-none focus:ring-2 dark:bg-slate-900/60 dark:text-white {{ $hasDescriptionError ? 'border-rose-500 focus:ring-rose-500' : 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-500/20 dark:border-white/[0.08]' }}"
    >{{ $draft['description'] }}</textarea>
    @error("translations.$locale.description")
        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
    @enderror
</div>

<div>
    <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
        {{ trans_or('admin.pages.form.content', 'Content') }}
    </label>
    <x-ui.rich-text-editor
        :name="$fieldPrefix.'[content]'"
        :value="$draft['content']"
        :media-label="trans_or('admin.media.insertImage', 'Insert image')"
        media
    />
    @error("translations.$locale.content")
        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
    @enderror
</div>
