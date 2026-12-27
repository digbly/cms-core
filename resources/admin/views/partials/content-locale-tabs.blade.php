{{-- Switches the content language edited by the surrounding `contentLocale` Alpine state. --}}
@if (count($contentLocales ?? []) > 1)
    <div>
        <span class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-400">
            {{ trans_or('admin.pages.form.language', 'Language') }}
        </span>
        <div class="flex w-fit flex-wrap gap-1 rounded-xl border border-slate-200/70 bg-slate-100/80 p-1 dark:border-white/[0.06] dark:bg-white/[0.04]">
            @foreach ($contentLocales as $code)
                <button
                    type="button"
                    @click="contentLocale = @js($code)"
                    :aria-pressed="(contentLocale === @js($code)).toString()"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-medium uppercase transition-colors"
                    :class="contentLocale === @js($code)
                        ? 'bg-white text-indigo-600 shadow-sm dark:bg-[#0F1626] dark:text-indigo-400'
                        : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200'"
                >
                    {{ $code }}
                </button>
            @endforeach
        </div>
        <p class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">
            {{ trans_or('admin.customize.translationHint', 'Empty translations show the default language. Adding, removing and reordering apply to every language.') }}
        </p>
    </div>
@endif
