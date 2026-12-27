@extends('admin::layouts.app')

@section('content')
    @php
        $actionButton = 'rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800';
    @endphp

    <div
        x-data="{
            editTarget: null,
            deleteTarget: null,
            updateUrlTemplate: @js(route('admin.languages.update', ['language' => '__ID__'])),
            deleteUrlTemplate: @js(route('admin.languages.destroy', ['language' => '__ID__'])),
            urlFor(template, id) {
                return template.replace('__ID__', encodeURIComponent(id));
            },
        }"
    >
        <div class="mb-6">
            <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('admin.languages.subtitle') }}</p>
        </div>

        @if ($abilities['create'])
            <x-ui.card class="mb-4 p-6">
                <form
                    method="POST"
                    action="{{ route('admin.languages.store') }}"
                    class="flex flex-wrap items-center gap-3"
                    x-data="{ names: @js($options), name: @js(old('name', '')) }"
                >
                    @csrf

                    <div class="min-w-[200px] flex-1">
                        <x-ui.select name="code" :error="false" x-on:change="name = names[$event.target.value] ?? ''" required>
                            <option value="">{{ __('admin.languages.form.selectLanguage') }}</option>
                            @foreach ($options as $code => $name)
                                <option value="{{ $code }}" @selected(old('code') === $code)>{{ $name }} ({{ $code }})</option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    <div class="min-w-[200px] flex-1">
                        <x-ui.input
                            name="name"
                            :error="false"
                            :placeholder="__('admin.languages.form.name')"
                            x-model="name"
                            maxlength="100"
                            required
                        />
                    </div>

                    <x-ui.button type="submit" icon="plus">{{ __('admin.languages.add') }}</x-ui.button>
                </form>
            </x-ui.card>
        @endif

        <x-ui.card class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:border-white/10 dark:bg-slate-900/40 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">{{ __('admin.languages.table.name') }}</th>
                            <th class="px-4 py-3">{{ __('admin.languages.table.code') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('admin.languages.table.actions') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                        @foreach ($languages as $language)
                            @php
                                $isDefault = $language->code === $defaultCode;
                                $target = ['id' => $language->id, 'name' => $language->name];
                            @endphp

                            <tr class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.03]">
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800 dark:text-slate-100">{{ $language->name }}</span>
                                    @if ($isDefault)
                                        <x-ui.badge variant="emerald" size="sm">{{ __('admin.languages.default') }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $language->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-0.5">
                                        <a
                                            href="{{ route('admin.languages.translations.index', $language) }}"
                                            title="{{ __('admin.languages.actions.translate') }}"
                                            aria-label="{{ __('admin.languages.actions.translate') }}"
                                            class="{{ $actionButton }}"
                                        >
                                            <i data-lucide="languages" class="h-4 w-4"></i>
                                        </a>

                                        @if ($abilities['update'])
                                            @if (! $isDefault)
                                                <form method="POST" action="{{ route('admin.languages.default', $language) }}" class="inline-flex">
                                                    @csrf
                                                    @method('PUT')
                                                    <button
                                                        type="submit"
                                                        title="{{ __('admin.languages.actions.setDefault') }}"
                                                        aria-label="{{ __('admin.languages.actions.setDefault') }}"
                                                        class="{{ $actionButton }}"
                                                    >
                                                        <i data-lucide="check" class="h-4 w-4"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <button
                                                type="button"
                                                title="{{ __('admin.languages.actions.edit') }}"
                                                aria-label="{{ __('admin.languages.actions.edit') }}"
                                                @click="editTarget = @js($target); $dispatch('open-modal-edit-language')"
                                                class="{{ $actionButton }}"
                                            >
                                                <i data-lucide="pencil" class="h-4 w-4"></i>
                                            </button>
                                        @endif

                                        @if ($abilities['delete'] && ! $isDefault && $language->code !== $fallbackCode)
                                            <button
                                                type="button"
                                                title="{{ __('admin.languages.actions.delete') }}"
                                                aria-label="{{ __('admin.languages.actions.delete') }}"
                                                @click="deleteTarget = @js($target); $dispatch('open-modal-delete-language')"
                                                class="rounded-lg p-2 text-rose-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>

        <x-ui.modal name="edit-language" :title="__('admin.languages.actions.edit')">
            <form method="POST" :action="editTarget ? urlFor(updateUrlTemplate, editTarget.id) : '#'" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input
                    name="name"
                    id="edit-language-name"
                    :error="false"
                    :label="__('admin.languages.form.name')"
                    x-bind:value="editTarget?.name"
                    maxlength="100"
                    required
                />

                <div class="flex justify-end gap-2">
                    <x-ui.button type="submit" icon="save">{{ __('admin.languages.form.save') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal name="delete-language" :title="__('admin.languages.actions.delete')">
            <p class="mb-2 text-sm font-semibold text-slate-800 dark:text-slate-100" x-text="deleteTarget?.name"></p>
            <p class="mb-5 text-sm text-slate-600 dark:text-slate-300">{{ __('admin.languages.deleteHint') }}</p>

            <form method="POST" :action="deleteTarget ? urlFor(deleteUrlTemplate, deleteTarget.id) : '#'" class="flex justify-end">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger">{{ __('admin.languages.actions.delete') }}</x-ui.button>
            </form>
        </x-ui.modal>
    </div>
@endsection
