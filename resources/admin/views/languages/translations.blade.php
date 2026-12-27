@extends('admin::layouts.app')

@section('content')
    <div class="mb-6 flex items-center gap-3">
        <a
            href="{{ route('admin.languages.index') }}"
            aria-label="{{ __('admin.languages.translations.back') }}"
            class="rounded-xl border border-slate-200 p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:border-white/10 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
        >
            <i data-lucide="arrow-left" class="h-5 w-5"></i>
        </a>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $title }}</h1>
    </div>

    <form method="GET" action="{{ route('admin.languages.translations.index', $language) }}" class="mb-4 flex flex-wrap items-center gap-3">
        <div class="w-full sm:w-48">
            <x-ui.select name="group" onchange="this.form.requestSubmit()">
                @foreach ($groups as $option)
                    <option value="{{ $option }}" @selected($option === $group)>{{ $option === '*' ? 'JSON' : $option }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <div class="min-w-[200px] flex-1">
            <x-ui.input name="search" :value="$search" :placeholder="__('admin.languages.translations.search')" />
        </div>

        <x-ui.button type="submit" variant="secondary" icon="search">{{ __('admin.languages.translations.filter') }}</x-ui.button>
    </form>

    <x-ui.card class="overflow-hidden">
        @if ($lines->isEmpty())
            <p class="px-6 py-14 text-center text-sm text-slate-500 dark:text-slate-400">{{ __('admin.languages.translations.empty') }}</p>
        @else
            <form method="POST" action="{{ route('admin.languages.translations.update', $language) }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="group" value="{{ $group }}" />

                <div class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($lines as $index => $line)
                        <div class="grid gap-4 px-4 py-3 sm:grid-cols-2" x-data="{ value: @js($line['value']) }">
                            <div class="min-w-0 text-sm">
                                <div class="break-all text-xs text-slate-500 dark:text-slate-400">{{ $line['key'] }}</div>
                                <div class="mt-1 text-slate-800 dark:text-slate-100">{{ $line['reference'] }}</div>
                                @if ($line['overridden'])
                                    <x-ui.badge variant="amber" size="sm">{{ __('admin.languages.translations.customized') }}</x-ui.badge>
                                @endif
                            </div>

                            <div>
                                <input type="hidden" name="lines[{{ $index }}][key]" value="{{ $line['key'] }}" />
                                <textarea
                                    name="lines[{{ $index }}][value]"
                                    aria-label="{{ $line['key'] }}"
                                    rows="2"
                                    maxlength="5000"
                                    x-model="value"
                                    @readonly(! $canUpdate)
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5 text-sm text-slate-900 transition-all duration-150 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-white/[0.08] dark:bg-slate-900/60 dark:text-white"
                                >{{ $line['value'] }}</textarea>

                                @if ($canUpdate && $line['overridden'])
                                    <button type="button" class="text-xs text-rose-500" @click="value = @js($line['file'])">
                                        {{ __('admin.languages.translations.restore') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($canUpdate)
                    <div class="flex justify-end px-4 py-3">
                        <x-ui.button type="submit" icon="save">{{ __('admin.languages.form.save') }}</x-ui.button>
                    </div>
                @endif
            </form>

            <x-ui.pagination :paginator="$lines" class="border-t border-slate-100 dark:border-white/[0.06]" />
        @endif
    </x-ui.card>
@endsection
