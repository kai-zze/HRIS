<x-filament-widgets::widget>
    <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-5 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-100 pb-3 dark:border-[var(--km-border)]">
            <div class="flex min-w-0 items-center gap-2">
                <x-heroicon-o-megaphone class="h-5 w-5 shrink-0 text-zinc-600 dark:text-zinc-400" />
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Bulletins &amp; Notices</h3>
            </div>
            <a href="{{ url('/portal/company-announcements') }}" wire:navigate class="km-touch-target km-focus-ring -my-1 inline-flex items-center px-2 text-xs font-semibold text-zinc-700 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white">
                View All &rarr;
            </a>
        </div>

        @if ($this->announcements->isEmpty())
            <div class="py-6 text-center text-xs text-zinc-600 dark:text-zinc-400">
                No active announcements for your company.
            </div>
        @else
            <div class="mt-3 divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach ($this->announcements as $notice)
                    <div class="py-2.5">
                        <div class="flex items-center gap-2">
                            @if ($notice->is_pinned)
                                <span class="rounded bg-zinc-200 px-1.5 py-0.5 text-[10px] font-bold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    PINNED
                                </span>
                            @endif
                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                {{ $notice->category }}
                            </span>
                            <span class="text-[11px] text-zinc-600 dark:text-zinc-400">
                                {{ $notice->published_at?->format('M d') }}
                            </span>
                        </div>
                        <h4 class="mt-1 font-semibold text-xs text-zinc-800 dark:text-zinc-200 line-clamp-1">
                            {{ $notice->title }}
                        </h4>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
