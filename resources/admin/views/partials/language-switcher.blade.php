@php
    $languages = value($adminLanguages ?? []);
    $currentLocale = app('translator')->getLocale();
@endphp

@if (count($languages) > 1)
    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
        <button
            type="button"
            @click="open = !open"
            aria-label="{{ __('common.shell.language') }}"
            aria-haspopup="menu"
            :aria-expanded="open.toString()"
            class="flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white"
        >
            <i data-lucide="languages" class="h-4.5 w-4.5"></i>
            <span class="uppercase">{{ $currentLocale }}</span>
        </button>

        <form
            method="POST"
            action="{{ route('admin.locale.update') }}"
            x-show="open"
            x-cloak
            role="menu"
            class="absolute right-0 z-50 mt-2 max-h-72 w-44 overflow-y-auto rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl shadow-slate-900/10 dark:border-white/10 dark:bg-slate-900 dark:shadow-black/40"
        >
            @csrf

            @foreach ($languages as $language)
                @php $selected = $language['code'] === $currentLocale; @endphp

                <button
                    type="submit"
                    name="locale"
                    value="{{ $language['code'] }}"
                    role="menuitemradio"
                    aria-checked="{{ $selected ? 'true' : 'false' }}"
                    class="flex w-full items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm transition {{ $selected ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}"
                >
                    <span class="flex-1 truncate text-left">{{ $language['name'] }}</span>
                    @if ($selected)
                        <i data-lucide="check" class="h-3.5 w-3.5 shrink-0"></i>
                    @endif
                </button>
            @endforeach
        </form>
    </div>
@endif
