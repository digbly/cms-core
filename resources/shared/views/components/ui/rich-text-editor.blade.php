@props([
    'name',
    'value' => '',
    'placeholder' => '',
    'minHeight' => 280,
    'maxHeight' => 600,
    'media' => false,
    'mediaLabel' => null,
])

@php
    $dotKey = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $resolvedValue = old($dotKey, $value);
@endphp

<div
    data-rich-editor-root
    data-placeholder="{{ $placeholder }}"
    @if ($media)
        data-rich-editor-media="1"
        data-rich-editor-media-label="{{ $mediaLabel ?? __('admin.media.insertImage') }}"
    @endif
    style="--ckeditor-min-height: {{ (int) $minHeight }}px; --ckeditor-max-height: {{ (int) $maxHeight }}px;"
    {{ $attributes->merge(['class' => 'ckeditor-wrapper overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-white/[0.08]']) }}
>
    <textarea name="{{ $name }}" data-rich-editor-source class="hidden">{{ $resolvedValue }}</textarea>
    <div data-rich-editor-target></div>
</div>
