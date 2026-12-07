<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data="{
            focusInput() {
                this.$nextTick(() => {
                    if (this.$refs.qrInput) {
                        this.$refs.qrInput.focus();
                    }
                });
            }
        }"
        x-init="focusInput()"
        @scan-processed.window="focusInput()"
    >
        {{-- Top Summary Bar --}}
        @php
            $summary = $this->todaySummary;
        @endphp
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Timed In ({{ $this->selectedDateLabel }})</p>
                <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $summary['total_in'] }}</p>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Late Arrivals</p>
                <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $summary['late'] }}</p>
            </div>
            <div class="rounded-xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Timed Out</p>
                <p class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $summary['timed_out'] }}</p>
            </div>
        </div>

        {{-- USB HID & Manual QR Scanner Station --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900">
                        <x-heroicon-o-qr-code class="h-6 w-6" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-zinc-900 dark:text-white">QR Attendance Scanner Station</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            Ready for USB QR scanner (auto-submits on scan) or manual Employee ID entry — {{ now()->format('l, M d, Y') }}
                        </p>
                    </div>
                </div>
            </div>

            <form
                wire:submit.prevent="processScan"
                x-on:submit="$nextTick(() => focusInput())"
                class="mt-5 flex flex-col gap-3 sm:flex-row"
            >
                <input
                    x-ref="qrInput"
                    type="text"
                    wire:model="scanInput"
                    placeholder="Scan QR badge or type Employee ID (e.g. STC-2026-0001)..."
                    autocomplete="off"
                    autofocus
                    class="w-full flex-1 rounded-lg border border-zinc-300 bg-zinc-50 px-4 py-3 font-mono text-sm text-zinc-900 placeholder-zinc-400 focus:border-zinc-900 focus:bg-white focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                />
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-zinc-900 px-6 py-3 text-sm font-semibold text-white transition hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
                >
                    Record Scan
                </button>
            </form>

            @if ($lastResult)
                @php
                    $bannerClasses = match ($lastResult['type']) {
                        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-200',
                        'warning' => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200',
                        'info' => 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-900/50 dark:bg-blue-950/30 dark:text-blue-200',
                        default => 'border-red-200 bg-red-50 text-red-900 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-200',
                    };
                @endphp
                <div class="mt-4 rounded-lg border p-4 {{ $bannerClasses }}">
                    <p class="text-sm font-bold">{{ $lastResult['title'] }}</p>
                    <p class="mt-0.5 text-sm">{{ $lastResult['message'] }}</p>
                </div>
            @endif
        </div>

        {{-- Attendance Log with Improved Calendar & Search --}}
        @php
            $todayStr = now()->toDateString();
            $yesterdayStr = now()->subDay()->toDateString();
            $isToday = $selectedDate === $todayStr;
            $isYesterday = $selectedDate === $yesterdayStr;
        @endphp
        <div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 border-b border-zinc-200 px-5 py-4 lg:flex-row lg:items-center lg:justify-between dark:border-zinc-800">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900 dark:text-white">Attendance Log</h3>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $this->selectedDateLabel }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    {{-- Search Employee --}}
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search name or ID..."
                        class="w-44 rounded-lg border border-zinc-300 bg-zinc-50 px-3 py-1.5 text-xs text-zinc-900 placeholder-zinc-400 focus:border-zinc-900 focus:bg-white focus:outline-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                    />

                    {{-- Quick Day Presets --}}
                    <div class="inline-flex rounded-lg border border-zinc-200 bg-zinc-50 p-0.5 dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="goToToday"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isToday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' }}"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            wire:click="goToYesterday"
                            class="rounded-md px-2.5 py-1 text-xs font-semibold transition {{ $isYesterday ? 'bg-zinc-900 text-white dark:bg-zinc-100 dark:text-zinc-900' : 'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' }}"
                        >
                            Yesterday
                        </button>
                    </div>

                    {{-- Prev / Calendar / Next --}}
                    <div class="inline-flex items-center overflow-hidden rounded-lg border border-zinc-300 bg-white dark:border-zinc-700 dark:bg-zinc-800">
                        <button
                            type="button"
                            wire:click="previousDay"
                            title="Previous Day"
                            class="border-r border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ‹
                        </button>
                        <input
                            id="attendance-date-filter"
                            type="date"
                            wire:model.live="selectedDate"
                            max="{{ $todayStr }}"
                            class="border-0 bg-transparent px-2.5 py-1 text-xs font-semibold text-zinc-900 focus:outline-none dark:text-white"
                        />
                        <button
                            type="button"
                            wire:click="nextDay"
                            title="Next Day"
                            @disabled($isToday)
                            class="border-l border-zinc-200 px-2.5 py-1.5 text-xs font-bold text-zinc-700 transition hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-700"
                        >
                            ›
                        </button>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-zinc-200 bg-zinc-50 text-xs uppercase text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/60">
                        <tr>
                            <th class="px-5 py-3">Employee</th>
                            <th class="px-5 py-3">ID</th>
                            <th class="px-5 py-3">Company</th>
                            <th class="px-5 py-3">Time In</th>
                            <th class="px-5 py-3">Time Out</th>
                            <th class="px-5 py-3">Late</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($this->todayScans as $dtr)
                            <tr>
                                <td class="px-5 py-3 font-medium text-zinc-900 dark:text-white">
                                    {{ $dtr->employee?->full_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->employee_number ?? '—' }}
                                </td>
                                <td class="px-5 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->employee?->entity?->short_name ?? '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_in ? \Carbon\Carbon::parse($dtr->time_in)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-zinc-900 dark:text-zinc-100">
                                    {{ $dtr->time_out ? \Carbon\Carbon::parse($dtr->time_out)->format('h:i A') : '—' }}
                                </td>
                                <td class="px-5 py-3 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $dtr->late_minutes > 0 ? "{$dtr->late_minutes} min" : '—' }}
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200">
                                        {{ $dtr->status instanceof \BackedEnum ? ucfirst(str_replace('_', ' ', $dtr->status->value)) : $dtr->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-sm text-zinc-500">
                                    No attendance records found for {{ $this->selectedDateLabel }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
