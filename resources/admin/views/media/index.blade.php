@extends('admin::layouts.app')

@section('content')
    @php
        $rows = $items->items();
        $detailFields = ['title', 'alt', 'caption', 'description'];
        $initialDetail = null;

        // Reopen the details modal with the failed submission's values so the
        // inline validation errors and old input are visible.
        if ($errors->hasAny($detailFields) && old('media_id')) {
            $mediaId = (string) old('media_id');

            foreach ($rows as $row) {
                if ((string) $row['id'] === $mediaId) {
                    $initialDetail = array_merge($row, [
                        'title' => old('title', $row['title']),
                        'alt' => old('alt', $row['alt']),
                        'caption' => old('caption', $row['caption']),
                        'description' => old('description', $row['description']),
                    ]);
                    break;
                }
            }

            if ($initialDetail === null) {
                $initialDetail = [
                    'id' => $mediaId,
                    'title' => old('title', ''),
                    'alt' => old('alt', ''),
                    'caption' => old('caption', ''),
                    'description' => old('description', ''),
                    'file_name' => null,
                    'mime_type' => null,
                    'size_formatted' => null,
                    'url' => null,
                    'is_image' => false,
                ];
            }
        }

        $detailState = $initialDetail ?? ['title' => '', 'alt' => '', 'caption' => '', 'description' => ''];

        $deleteMessage = trans_or(
            'admin.media.deleteDialog.description',
            'Are you sure you want to delete this file? This cannot be undone.'
        );
        $copyUrlLabel = trans_or('admin.media.details.copyUrl', 'Copy URL');
        $copiedLabel = trans_or('admin.media.details.copied', 'Copied');

        $filterUrl = function (array $overrides = []) use ($filters): string {
            $params = array_merge([
                'search' => $filters['search'] ?? null,
                'type' => $filters['type'] ?? null,
                'month' => $filters['month'] ?? null,
            ], $overrides);

            return route('admin.media.index', array_filter(
                $params,
                fn ($value) => $value !== null && $value !== '' && $value !== 'all'
            ));
        };

        $tabs = [
            ['key' => 'all', 'label' => trans_or('admin.media.filters.all', 'All media'), 'icon' => 'folder-open'],
            ['key' => 'image', 'label' => trans_or('admin.media.filters.image', 'Images'), 'icon' => 'image'],
            ['key' => 'document', 'label' => trans_or('admin.media.filters.document', 'Files'), 'icon' => 'file-text'],
        ];
        $activeType = $filters['type'] ?? 'all';
    @endphp

    <div
        x-data="{
            detail: @js($detailState),
            detailOpen: @js($initialDetail !== null),
            deleteTarget: null,
            copiedId: null,
            selected: [],
            bulkOpen: false,
            updateUrlTemplate: @js(route('admin.media.update', ['media' => '__MEDIA__'])),
            deleteUrlTemplate: @js(route('admin.media.destroy', ['media' => '__MEDIA__'])),
            deleteMessage: @js($deleteMessage),
            urlFor(template, id) {
                return template.replace('__MEDIA__', encodeURIComponent(id));
            },
            openDetail(item) {
                this.detail = { ...item };
                this.detailOpen = true;
            },
            closeDetail() {
                this.detailOpen = false;
            },
            askDelete(item) {
                if (!item || !item.id) {
                    return;
                }
                this.deleteTarget = item;
                this.detailOpen = false;
            },
            closeDelete() {
                this.deleteTarget = null;
            },
            async copyUrl(item) {
                const url = item ? item.url : null;

                if (!url) {
                    return;
                }

                let copied = false;

                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(url);
                        copied = true;
                    }
                } catch (error) {
                    copied = false;
                }

                if (!copied) {
                    try {
                        const helper = document.createElement('textarea');
                        helper.value = url;
                        helper.setAttribute('readonly', '');
                        helper.style.position = 'fixed';
                        helper.style.opacity = '0';
                        document.body.appendChild(helper);
                        helper.select();
                        copied = document.execCommand('copy');
                        document.body.removeChild(helper);
                    } catch (error) {
                        copied = false;
                    }
                }

                if (!copied) {
                    console.error('Failed to copy the URL.');
                    return;
                }

                this.copiedId = item.id;
                window.setTimeout(() => {
                    if (this.copiedId === item.id) {
                        this.copiedId = null;
                    }
                }, 1600);
            },
            pageIds() {
                return Array.from(document.querySelectorAll('#media-results [data-media-id]'), (node) => node.dataset.mediaId);
            },
            toggleAll() {
                const ids = this.pageIds();
                this.selected = ids.every((id) => this.selected.includes(id)) ? [] : ids;
            },
            async refreshLibrary() {
                try {
                    const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, credentials: 'same-origin' });

                    if (!response.ok) {
                        throw new Error(`Request failed with status ${response.status}`);
                    }

                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    document.getElementById('media-results').innerHTML = page.getElementById('media-results').innerHTML;
                    this.selected = this.selected.filter((id) => this.pageIds().includes(id));
                } catch (error) {
                    console.error('Failed to refresh the media library.', error);
                    window.location.reload();
                }
            },
        }"
        @keydown.escape.window="if (bulkOpen) bulkOpen = false; else if (deleteTarget) closeDelete(); else if (detailOpen) closeDetail();"
    >
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.media.subtitle', 'Upload, organise and reuse images and documents.') }}</p>
            </div>
        </div>

        @if ($abilities['create'])
            <div
                x-data="mediaUploader(@js($upload))"
                @media-uploaded="refreshLibrary()"
                @dragenter.window="dragEnter($event)"
                @dragover.window="dragOver($event)"
                @dragleave.window="dragLeave($event)"
                @drop.window="drop($event)"
                class="mb-6"
            >
                <input x-ref="fileInput" type="file" multiple :accept="accept" class="hidden" @change="addFiles($event.target.files); $event.target.value = ''" />

                <button
                    type="button"
                    @click="$refs.fileInput.click()"
                    class="flex w-full flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-slate-300 px-6 py-8 text-center transition-colors hover:border-indigo-400 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-900/40"
                >
                    <i data-lucide="upload-cloud" class="h-6 w-6 text-slate-400"></i>
                    <span class="text-sm font-medium text-slate-700 dark:text-slate-200">{{ trans_or('admin.media.dropzone.title', 'Click or drag files here to upload') }}</span>
                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ __('admin.media.dropzone.hint', ['size' => \Digbly\Core\Admin\Support\MediaUploadSettings::formatSize($upload['maxSize'])]) }}</span>
                </button>

                @include('admin::media.partials.upload-queue')

                <div x-show="dragging" x-cloak class="pointer-events-none fixed inset-0 z-[60] flex items-center justify-center bg-indigo-600/20 p-6 backdrop-blur-sm">
                    <div class="flex h-full w-full flex-col items-center justify-center gap-3 rounded-3xl border-4 border-dashed border-indigo-500 text-indigo-700 dark:text-indigo-200">
                        <i data-lucide="upload-cloud" class="h-10 w-10"></i>
                        <p class="text-lg font-semibold">{{ __('admin.media.upload.drop') }}</p>
                    </div>
                </div>
            </div>
        @endif

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="flex gap-1 rounded-xl border border-slate-200 p-1 dark:border-white/10">
                @foreach ($tabs as $tab)
                    <a
                        href="{{ $filterUrl(['type' => $tab['key']]) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium transition {{ $activeType === $tab['key'] ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/30' : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800' }}"
                    >
                        <i data-lucide="{{ $tab['icon'] }}" class="h-3.5 w-3.5"></i>
                        {{ $tab['label'] }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.media.index') }}" class="flex flex-1 items-center gap-3">
                @if (! empty($filters['type']))
                    <input type="hidden" name="type" value="{{ $filters['type'] }}" />
                @endif

                <div class="min-w-[180px] flex-1">
                    <x-ui.input
                        name="search"
                        icon="search"
                        :value="$filters['search'] ?? ''"
                        :placeholder="trans_or('admin.media.filters.searchPlaceholder', 'Search media...')"
                    />
                </div>

                <input
                    type="month"
                    name="month"
                    value="{{ $filters['month'] ?? '' }}"
                    aria-label="{{ trans_or('admin.media.filters.allMonths', 'All dates') }}"
                    onchange="this.form.requestSubmit()"
                    class="rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                />
            </form>
        </div>

        <div id="media-results">
        @if ($abilities['delete'] && count($rows) > 0)
            <div class="mb-3 flex min-h-9 flex-wrap items-center gap-2 text-xs">
                <button type="button" @click="toggleAll()" class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-slate-600 hover:bg-slate-100 dark:border-white/10 dark:text-slate-300 dark:hover:bg-slate-800">
                    {{ __('admin.media.bulk.selectAll') }}
                </button>

                <div x-show="selected.length > 0" x-cloak class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-slate-600 dark:text-slate-300" x-text="@js(__('admin.media.bulk.selected')).replace('__COUNT__', selected.length)"></span>
                    <button type="button" @click="selected = []" class="rounded-lg px-2 py-1.5 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                        {{ __('admin.media.bulk.clear') }}
                    </button>
                    <x-ui.button variant="danger" size="xs" icon="trash-2" @click="bulkOpen = true">
                        {{ __('admin.media.bulk.delete') }}
                    </x-ui.button>
                </div>
            </div>
        @endif

        @if (count($rows) === 0)
            <x-ui.card>
                <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                        <i data-lucide="folder-open" class="h-6 w-6"></i>
                    </span>
                    <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ trans_or('admin.media.empty', 'No media found.') }}</p>
                    <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.media.emptyHint', 'Upload files or adjust your filters.') }}</p>
                </div>
            </x-ui.card>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                @foreach ($rows as $item)
                    <div
                        data-media-id="{{ $item['id'] }}"
                        :class="selected.includes(@js($item['id'])) ? 'ring-2 ring-indigo-500' : ''"
                        class="group relative overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm shadow-slate-900/5 transition hover:-translate-y-0.5 hover:shadow-md dark:border-white/10 dark:bg-slate-900/60 dark:shadow-black/20"
                    >
                        @if ($abilities['delete'])
                            <label class="absolute left-2 top-2 z-10 flex cursor-pointer rounded-md bg-white/90 p-1 shadow-sm dark:bg-slate-900/90">
                                <input type="checkbox" value="{{ $item['id'] }}" x-model="selected" aria-label="{{ $item['title'] ?? $item['file_name'] }}" class="h-4 w-4 accent-indigo-600" />
                            </label>
                        @endif

                        <button
                            type="button"
                            @click="openDetail(@js($item))"
                            aria-label="{{ $item['title'] ?? $item['file_name'] ?? trans_or('admin.media.item.open', 'View details') }}"
                            class="flex h-32 w-full items-center justify-center overflow-hidden bg-slate-50 dark:bg-slate-800/60"
                        >
                            @if ($item['is_image'] && $item['url'])
                                <img
                                    src="{{ $item['thumb_url'] ?? $item['url'] }}"
                                    alt="{{ $item['alt'] ?? $item['title'] ?? '' }}"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                />
                            @else
                                @php
                                    $mime = (string) $item['mime_type'];
                                    $icon = match (true) {
                                        str_starts_with($mime, 'video/') => 'film',
                                        str_starts_with($mime, 'audio/') => 'music',
                                        $mime === 'application/zip' => 'file-archive',
                                        default => 'file-text',
                                    };
                                @endphp
                                <span class="flex flex-col items-center gap-1.5 text-slate-400">
                                    <i data-lucide="{{ $icon }}" class="h-8 w-8"></i>
                                    <span class="text-[10px] font-semibold uppercase">{{ $item['extension'] }}</span>
                                </span>
                            @endif
                        </button>

                        <div class="flex items-center justify-between gap-2 p-2.5">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-medium text-slate-700 dark:text-slate-200">{{ $item['title'] ?? $item['file_name'] }}</p>
                                <p class="text-[10px] text-slate-400">{{ $item['size_formatted'] }}</p>
                            </div>

                            <div class="flex shrink-0 gap-0.5">
                                <button
                                    type="button"
                                    title="{{ $copyUrlLabel }}"
                                    aria-label="{{ $copyUrlLabel }}"
                                    @click="copyUrl(@js($item))"
                                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800"
                                >
                                    <span x-show="copiedId !== @js($item['id'])"><i data-lucide="copy" class="h-3.5 w-3.5"></i></span>
                                    <span x-show="copiedId === @js($item['id'])" x-cloak><i data-lucide="check" class="h-3.5 w-3.5 text-emerald-500"></i></span>
                                </button>

                                @if ($abilities['delete'])
                                    <button
                                        type="button"
                                        title="{{ trans_or('admin.media.details.delete', 'Delete') }}"
                                        aria-label="{{ trans_or('admin.media.details.delete', 'Delete') }}"
                                        @click="askDelete(@js($item))"
                                        class="rounded-lg p-1.5 text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                    >
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <x-ui.pagination :paginator="$items" class="mt-6" />
        </div>

        {{-- Details --}}
        <div
            x-show="detailOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeDetail()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeDetail()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="media-detail-title"
                class="relative max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="media-detail-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.media.details.title', 'Media details') }}</h2>
                    <button type="button" @click="closeDetail()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-3">
                        <div class="flex min-h-[160px] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-800/60">
                            <template x-if="detail && detail.is_image && detail.url">
                                <img :src="detail.url" :alt="detail.alt ?? ''" class="max-h-60 object-contain" />
                            </template>

                            <template x-if="detailOpen && detail && detail.url && detail.mime_type?.startsWith('video/')">
                                <video :src="detail.url" controls preload="metadata" class="max-h-60 w-full"></video>
                            </template>

                            <template x-if="detailOpen && detail && detail.url && detail.mime_type?.startsWith('audio/')">
                                <audio :src="detail.url" controls preload="metadata" class="w-full px-3"></audio>
                            </template>

                            <template x-if="detail && !detail.is_image && detail.url && !/^(video|audio)\//.test(detail.mime_type ?? '')">
                                <a :href="detail.url" target="_blank" rel="noreferrer" class="flex flex-col items-center gap-2 text-sm text-indigo-600 dark:text-indigo-400">
                                    <i data-lucide="external-link" class="h-6 w-6"></i>
                                    {{ trans_or('admin.media.details.openInNewTab', 'Open in new tab') }}
                                </a>
                            </template>

                            <template x-if="!detail || !detail.url">
                                <span class="text-sm text-slate-400">{{ trans_or('admin.media.details.previewUnavailable', 'Preview unavailable') }}</span>
                            </template>
                        </div>

                        <dl class="space-y-1 text-xs">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ trans_or('admin.media.details.meta.file', 'File') }}</dt>
                                <dd class="truncate font-medium" x-text="detail?.file_name ?? '—'"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ trans_or('admin.media.details.meta.type', 'Type') }}</dt>
                                <dd class="font-medium" x-text="detail?.mime_type ?? '—'"></dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-500">{{ trans_or('admin.media.details.meta.size', 'Size') }}</dt>
                                <dd class="font-medium" x-text="detail?.size_formatted ?? '—'"></dd>
                            </div>
                        </dl>
                    </div>

                    <form
                        id="media-details-form"
                        method="POST"
                        :action="detail && detail.id ? urlFor(updateUrlTemplate, detail.id) : '#'"
                        class="space-y-3"
                        novalidate
                    >
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="media_id" :value="detail?.id ?? ''" />

                        <x-ui.input
                            name="title"
                            :label="trans_or('admin.media.details.fields.title', 'Title')"
                            x-model="detail.title"
                        />
                        <x-ui.input
                            name="alt"
                            :label="trans_or('admin.media.details.fields.alt', 'Alt text')"
                            x-model="detail.alt"
                        />
                        <x-ui.input
                            name="caption"
                            :label="trans_or('admin.media.details.fields.caption', 'Caption')"
                            x-model="detail.caption"
                        />

                        <div class="w-full">
                            <label for="media-description" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
                                {{ trans_or('admin.media.details.fields.description', 'Description') }}
                            </label>
                            <textarea
                                id="media-description"
                                name="description"
                                rows="3"
                                x-model="detail.description"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                            ></textarea>
                            @if ($errors->first('description'))
                                <p class="mt-1 text-xs text-rose-500">{{ $errors->first('description') }}</p>
                            @endif
                        </div>

                    </form>
                </div>

                <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 dark:border-white/[0.06]">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button variant="secondary" size="sm" icon="copy" type="button" @click="copyUrl(detail)" x-show="detail && detail.url">
                            {{ $copyUrlLabel }}
                        </x-ui.button>

                        @if ($abilities['delete'])
                            <x-ui.button variant="danger" size="sm" icon="trash-2" type="button" @click="askDelete(detail)">
                                {{ trans_or('admin.media.details.delete', 'Delete') }}
                            </x-ui.button>
                        @endif
                    </div>

                    @if ($abilities['update'])
                        <x-ui.button type="submit" form="media-details-form" icon="save">
                            {{ trans_or('admin.media.details.save', 'Save') }}
                        </x-ui.button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Delete confirmation --}}
        <div
            x-show="deleteTarget !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.escape.window="closeDelete()"
        >
            <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="closeDelete()"></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="delete-media-title"
                class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="delete-media-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.media.deleteDialog.title', 'Delete media') }}</h2>
                    <button type="button" @click="closeDelete()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <p class="mb-5 text-sm text-slate-600 dark:text-slate-300" x-text="deleteMessage.replace(/\{\{name\}\}/g, deleteTarget ? (deleteTarget.title || deleteTarget.file_name || '') : '')"></p>

                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" @click="closeDelete()">
                        {{ trans_or('admin.media.deleteDialog.cancel', 'Cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="deleteTarget ? urlFor(deleteUrlTemplate, deleteTarget.id) : '#'">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">
                            {{ trans_or('admin.media.deleteDialog.confirm', 'Delete') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>

        @if ($abilities['delete'])
            <div x-show="bulkOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" @click="bulkOpen = false"></div>

                <div role="dialog" aria-modal="true" aria-labelledby="bulk-delete-title" class="relative w-full max-w-md rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl dark:border-white/10 dark:bg-slate-900">
                    <h2 id="bulk-delete-title" class="mb-3 text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ __('admin.media.deleteDialog.title') }}</h2>
                    <p class="mb-5 text-sm text-slate-600 dark:text-slate-300" x-text="@js(__('admin.media.bulk.confirm')).replace('__COUNT__', selected.length)"></p>

                    <div class="flex justify-end gap-2">
                        <x-ui.button variant="secondary" @click="bulkOpen = false">
                            {{ __('admin.media.deleteDialog.cancel') }}
                        </x-ui.button>
                        <form method="POST" action="{{ route('admin.media.bulk-destroy') }}">
                            @csrf
                            @method('DELETE')
                            <template x-for="id in selected" :key="id">
                                <input type="hidden" name="ids[]" :value="id" />
                            </template>
                            <x-ui.button type="submit" variant="danger">
                                {{ __('admin.media.deleteDialog.confirm') }}
                            </x-ui.button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
