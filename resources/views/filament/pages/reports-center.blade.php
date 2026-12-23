<x-filament-panels::page>
    <div class="space-y-4 sm:space-y-6">
        {{-- Header Card with Generous Inset --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                <div class="flex min-w-0 items-start gap-3 sm:items-center sm:gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-zinc-50 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                        <x-heroicon-o-chart-bar-square class="h-5 w-5" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-zinc-900 sm:text-lg dark:text-white">Compliance &amp; Reports Center</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            Generate and download official statutory schedules, attendance analytics, and multi-entity workforce registries.
                        </p>
                    </div>
                </div>
                @if($canFilterEntities)
                    <div class="flex w-full flex-col items-stretch gap-2 sm:w-auto sm:flex-row sm:items-center sm:gap-3">
                        <label for="reports-entity-filter" class="text-xs font-semibold text-zinc-600 dark:text-zinc-400">Filter Entity:</label>
                        <select
                            id="reports-entity-filter"
                            wire:model.live="selectedEntityId"
                            class="w-full min-w-0 rounded-lg border border-zinc-300 bg-white px-3 py-2 text-xs text-zinc-800 focus:border-zinc-500 focus:ring-zinc-500 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200"
                        >
                            <option value="">All Operating Entities</option>
                            @foreach(\App\Models\Entity::cachedActiveRows() as $ent)
                                <option value="{{ $ent['id'] }}">{{ $ent['short_name'] }} — {{ $ent['code'] }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>

        {{-- 4 Primary Export Cards Grid with Proper Padding & Tokenized Actions --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">

            {{-- 1. Headcount & Demographics --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900 flex flex-col justify-between">
                <div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-heroicon-o-users class="h-5 w-5 shrink-0 text-zinc-500 dark:text-zinc-400" />
                            <h3 class="font-bold text-base text-zinc-900 dark:text-white">Headcount & Demographics</h3>
                        </div>
                        <span class="text-xs text-zinc-600 dark:text-zinc-300 font-medium">DOLE Compliant</span>
                    </div>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed mb-6">
                        Comprehensive employee roster broken down by entity, department, position, regularization status, civil status, and salary rates.
                    </p>
                </div>
                @include('filament.pages.partials.report-export-buttons', ['method' => 'downloadHeadcountReport'])
            </div>

            {{-- 2. Attendance & Tardiness --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900 flex flex-col justify-between">
                <div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-heroicon-o-clock class="h-5 w-5 shrink-0 text-zinc-500 dark:text-zinc-400" />
                            <h3 class="font-bold text-base text-zinc-900 dark:text-white">Attendance, Tardiness & OT</h3>
                        </div>
                        <span class="text-xs text-zinc-600 dark:text-zinc-300 font-medium">QR & DTR Logs</span>
                    </div>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed mb-4">
                        Export daily punch analytics, calculated late minutes, undertime, absences, and overtime multipliers.
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
                        <div>
                            <label for="reports-attendance-start" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Start Date:</label>
                            <input
                                id="reports-attendance-start"
                                type="date"
                                wire:model="attendanceStartDate"
                                class="w-full rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs focus:border-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label for="reports-attendance-end" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">End Date:</label>
                            <input
                                id="reports-attendance-end"
                                type="date"
                                wire:model="attendanceEndDate"
                                class="w-full rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs focus:border-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
                @include('filament.pages.partials.report-export-buttons', ['method' => 'downloadAttendanceReport'])
            </div>

            {{-- 3. Statutory Remittance --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900 flex flex-col justify-between">
                <div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-heroicon-o-banknotes class="h-5 w-5 shrink-0 text-zinc-500 dark:text-zinc-400" />
                            <h3 class="font-bold text-base text-zinc-900 dark:text-white">Statutory Remittance</h3>
                        </div>
                        <span class="text-xs text-zinc-600 dark:text-zinc-300 font-medium">{{ $statutoryYear }} Tables</span>
                    </div>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed mb-4">
                        Itemized remittance schedule comparing employee deductions against employer counterparts for government filing (SSS, PhilHealth, Pag-IBIG, BIR).
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-6">
                        <div>
                            <label for="reports-statutory-year" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Calendar Year:</label>
                            <input
                                id="reports-statutory-year"
                                type="number"
                                wire:model="statutoryYear"
                                class="w-full rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs focus:border-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label for="reports-statutory-month" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Month:</label>
                            <select
                                id="reports-statutory-month"
                                wire:model="statutoryMonth"
                                class="w-full rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-xs text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                            >
                                @foreach(range(1, 12) as $m)
                                    <option value="{{ $m }}">{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                @include('filament.pages.partials.report-export-buttons', ['method' => 'downloadStatutoryReport'])
            </div>

            {{-- 4. Leave Utilization & Forfeiture --}}
            <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900 flex flex-col justify-between">
                <div>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <x-heroicon-o-calendar-days class="h-5 w-5 shrink-0 text-zinc-500 dark:text-zinc-400" />
                            <h3 class="font-bold text-base text-zinc-900 dark:text-white">Leave Balances & Utilization</h3>
                        </div>
                        <span class="text-xs text-zinc-600 dark:text-zinc-300 font-medium">Year-End Audit</span>
                    </div>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 leading-relaxed mb-4">
                        Annual leave reconciliation showing allocated credits, approved days taken, pending requests, and balances available for conversion or forfeiture.
                    </p>
                    <div class="mb-6">
                        <label for="reports-leave-year" class="block text-[11px] font-medium text-zinc-600 dark:text-zinc-400 mb-1">Audit Year:</label>
                        <select
                            id="reports-leave-year"
                            wire:model="leaveYear"
                            class="w-full rounded-lg border border-zinc-300 bg-white px-2.5 py-1.5 text-xs text-zinc-800 focus:border-zinc-500 focus:outline-none focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white"
                        >
                            @for($y = (int) date('Y'); $y >= (int) date('Y') - 3; $y--)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                @include('filament.pages.partials.report-export-buttons', ['method' => 'downloadLeaveUtilizationReport'])
            </div>

        </div>
    </div>
</x-filament-panels::page>
