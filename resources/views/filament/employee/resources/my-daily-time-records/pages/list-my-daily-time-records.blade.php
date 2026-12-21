<x-filament-panels::page>
    @php
        $todayStr = now()->toDateString();
        $yesterdayStr = now()->subDay()->toDateString();
        $isToday = $selectedDate === $todayStr;
        $isYesterday = $selectedDate === $yesterdayStr;
    @endphp

    <div class="space-y-6">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Attendance Log</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->selectedDateLabel }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="goToToday"
                            class="km-touch-target km-focus-ring rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isToday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="goToYesterday"
                            class="km-touch-target km-focus-ring rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isYesterday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white' }}"
                        >
                            Yesterday
                        </button>
                    </div>

                    <div class="inline-flex items-center overflow-hidden rounded-lg border border-zinc-300 bg-white dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="previousDay"
                            title="Previous Day"
                            aria-label="Previous day"
                            class="km-focus-ring km-touch-target border-r border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ‹
                        </button>
                        <input
                            id="employee-dtr-date-filter"
                            type="date"
                            wire:model.live="selectedDate"
                            aria-label="Filter attendance date"
                            max="{{ $todayStr }}"
                            class="km-focus-ring min-w-0 border-0 bg-transparent px-2.5 py-1 text-xs font-semibold text-zinc-900 dark:text-white"
                        />
                        <button
                            type="button"
                            wire:click="nextDay"
                            title="Next Day"
                            aria-label="Next day"
                            @disabled($isToday)
                            class="km-focus-ring km-touch-target border-l border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ›
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{ $this->content }}
    </div>
</x-filament-panels::page>
