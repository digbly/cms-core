{{-- Rendered inside a `mediaUploader` component. --}}
<div x-show="queue.length > 0" x-cloak class="mt-3 rounded-2xl border border-slate-200/80 bg-white p-3 dark:border-white/10 dark:bg-slate-900/60">
    <div class="mb-2 flex items-center justify-between gap-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500" aria-live="polite">
            {{ __('admin.media.upload.queue') }}
            <span x-text="`${queue.filter((item) => item.status === 'done').length}/${queue.length}`"></span>
        </p>
        <button type="button" @click="clearFinished()" class="rounded-lg px-2 py-1 text-xs text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
            {{ __('admin.media.upload.clear') }}
        </button>
    </div>

    <ul class="max-h-56 space-y-2 overflow-y-auto">
        <template x-for="item in queue" :key="item.key">
            <li class="flex items-center gap-3">
                <div class="min-w-0 flex-1">
                    <div class="flex justify-between gap-3 text-xs">
                        <span class="truncate font-medium text-slate-700 dark:text-slate-200" x-text="item.name"></span>
                        <span class="shrink-0 tabular-nums text-slate-400">
                            <span x-show="item.status === 'uploading'" x-text="`${item.progress}%`"></span>
                            <span x-show="item.status === 'queued'">{{ __('admin.media.upload.queued') }}</span>
                            <span x-show="item.status === 'processing'">{{ __('admin.media.upload.processing') }}</span>
                            <span x-show="item.status === 'done'" class="text-emerald-500">{{ __('admin.media.upload.done') }}</span>
                        </span>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        <div
                            class="h-full rounded-full transition-all duration-200"
                            :class="{ 'bg-emerald-500': item.status === 'done', 'bg-rose-500': ['error', 'invalid'].includes(item.status), 'bg-indigo-600': !['done', 'error', 'invalid'].includes(item.status) }"
                            :style="`width: ${['error', 'invalid'].includes(item.status) ? 100 : item.progress}%`"
                        ></div>
                    </div>
                    <p x-show="item.error" class="mt-1 text-xs text-rose-500" x-text="item.error"></p>
                </div>

                <span x-show="item.status === 'error'" class="inline-flex">
                    <button type="button" @click="retry(item)" title="{{ __('admin.media.errors.retry') }}" aria-label="{{ __('admin.media.errors.retry') }}" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i data-lucide="rotate-cw" class="h-3.5 w-3.5"></i>
                    </button>
                </span>
                <span x-show="item.status !== 'processing'" class="inline-flex">
                    <button type="button" @click="remove(item)" title="{{ __('admin.media.upload.remove') }}" aria-label="{{ __('admin.media.upload.remove') }}" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <i data-lucide="x" class="h-3.5 w-3.5"></i>
                    </button>
                </span>
            </li>
        </template>
    </ul>
</div>
