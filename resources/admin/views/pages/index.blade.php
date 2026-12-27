@extends('admin::layouts.app')

@section('content')
    @php
        $rows = $pages->items();

        $deleteMessage = trans_or(
            'admin.pages.deleteDialog.description',
            'Are you sure you want to delete this page? This cannot be undone.'
        );
        [$deleteBefore, $deleteAfter] = array_pad(explode('{{name}}', $deleteMessage, 2), 2, '');

        $emptyTitle = trans_or('admin.pages.empty', 'No pages found.');
        $emptyHint = trans_or('admin.pages.emptyHint', 'Create your first page to get started.');

        $actionButton = 'rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800';
    @endphp

    <div
        x-data="{
            deleteTarget: null,
            deleteUrlTemplate: @js(route('admin.pages.destroy', ['page' => '__PAGE__'])),
            urlFor(template, id) {
                return template.replace('__PAGE__', encodeURIComponent(id));
            },
            askDelete(page) {
                this.deleteTarget = page;
            },
            closeDelete() {
                this.deleteTarget = null;
            },
        }"
        @keydown.escape.window="if (deleteTarget) closeDelete();"
    >
        <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ trans_or('admin.pages.subtitle', 'Create and manage the static pages of your site.') }}</p>
            </div>

            @if ($abilities['create'])
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button icon="plus" :href="route('admin.pages.create')">
                        {{ trans_or('admin.pages.addPage', 'Add page') }}
                    </x-ui.button>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('admin.pages.index') }}" class="mb-4 flex flex-wrap items-center gap-3">
            <div class="min-w-[200px] flex-1">
                <x-ui.input
                    name="search"
                    icon="search"
                    :value="$filters['search'] ?? ''"
                    :placeholder="trans_or('admin.pages.filters.searchPlaceholder', 'Search pages...')"
                />
            </div>

            <div class="w-full sm:w-48">
                {{-- Distinct id: the create/edit modal also renders a `status` select. --}}
                <x-ui.select id="filter-status" name="status" onchange="this.form.requestSubmit()">
                    <option value="">{{ trans_or('admin.pages.filters.allStatuses', 'All statuses') }}</option>
                    <option value="published" @selected(($filters['status'] ?? null) === 'published')>{{ trans_or('admin.pages.status.published', 'Published') }}</option>
                    <option value="draft" @selected(($filters['status'] ?? null) === 'draft')>{{ trans_or('admin.pages.status.draft', 'Draft') }}</option>
                </x-ui.select>
            </div>

            <x-ui.button type="submit" variant="secondary">
                {{ trans_or('admin.pages.filters.search', 'Search') }}
            </x-ui.button>
        </form>

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.title', 'Title') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.slug', 'Slug') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.status', 'Status') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.form.template', 'Template') }}</th>
                            <th class="px-4 py-3">{{ trans_or('admin.pages.table.created', 'Created') }}</th>
                            <th class="px-4 py-3 text-right">{{ trans_or('admin.users.table.actions', 'Actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @forelse ($rows as $page)
                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-100">{{ $page['title'] }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-slate-500 dark:text-slate-400">/{{ $page['slug'] }}</td>
                                <td class="px-4 py-3">
                                    @if ($page['status'] === 'published')
                                        <x-ui.badge variant="emerald" dot size="sm">{{ trans_or('admin.pages.status.published', 'Published') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="amber" dot size="sm">{{ trans_or('admin.pages.status.draft', 'Draft') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $page['template'] ?: '—' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">
                                    @if (! empty($page['created_at']))
                                        {{ \Illuminate\Support\Carbon::parse($page['created_at'])->format('M j, Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-0.5">
                                        @if ($abilities['update'])
                                            <a
                                                href="{{ route('admin.pages.edit', ['page' => $page['id']]) }}"
                                                title="{{ trans_or('admin.pages.form.editTitle', 'Edit page') }}"
                                                aria-label="{{ trans_or('admin.pages.form.editTitle', 'Edit page') }}"
                                                class="{{ $actionButton }} inline-flex"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </a>
                                        @endif
                                        @if ($abilities['delete'])
                                            <button
                                                type="button"
                                                title="{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}"
                                                aria-label="{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}"
                                                @click="askDelete({ id: @js($page['id']), title: @js($page['title']) })"
                                                class="rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500">
                                            <i data-lucide="file-text" class="h-6 w-6"></i>
                                        </span>
                                        <p class="mt-4 text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $emptyTitle }}</p>
                                        @if ($emptyHint !== '' && ! str_contains($emptyTitle, $emptyHint))
                                            <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ $emptyHint }}</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-ui.pagination :paginator="$pages" class="border-t border-slate-100 dark:border-white/[0.06]" />
        </x-ui.card>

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
                aria-labelledby="delete-page-title"
                class="relative max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-slate-900/20 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/50"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 id="delete-page-title" class="text-lg font-semibold tracking-tight text-slate-900 dark:text-white">{{ trans_or('admin.pages.deleteDialog.title', 'Delete page') }}</h2>
                    <button type="button" @click="closeDelete()" aria-label="Close" class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>

                <p class="mb-5 text-sm text-slate-600 dark:text-slate-300">
                    {{ $deleteBefore }}<span x-text="deleteTarget ? deleteTarget.title : ''"></span>{{ $deleteAfter }}
                </p>

                <div class="flex justify-end gap-2">
                    <x-ui.button variant="secondary" @click="closeDelete()">
                        {{ trans_or('admin.pages.deleteDialog.cancel', 'Cancel') }}
                    </x-ui.button>
                    <form method="POST" :action="deleteTarget ? urlFor(deleteUrlTemplate, deleteTarget.id) : '#'">
                        @csrf
                        @method('DELETE')
                        <x-ui.button type="submit" variant="danger">
                            {{ trans_or('admin.pages.deleteDialog.confirm', 'Delete') }}
                        </x-ui.button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
