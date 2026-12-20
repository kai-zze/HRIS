<x-filament-panels::page>
    <div class="mx-auto max-w-4xl py-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8 dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col items-center text-center">
                <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-zinc-100 text-zinc-600 ring-1 ring-zinc-300/40 dark:bg-zinc-800 dark:text-zinc-400">
                    <x-filament::icon
                        icon="heroicon-o-qr-code"
                        class="h-8 w-8"
                    />
                </div>

                <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-300 dark:ring-emerald-400/20">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Live QR ID Attendance
                </span>

                <h2 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                    Attendance &amp; QR Scan Terminal
                </h2>

                <p class="mt-2 max-w-xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                    Employee time-in and time-out punches are recorded in real time through the
                    <strong class="font-semibold text-gray-900 dark:text-white">Attendance &amp; QR Scan</strong>
                    terminal. Open the terminal to scan employee QR IDs, monitor today's attendance, or import offline punch backups.
                </p>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-qr-code" class="h-4 w-4 text-zinc-500" />
                        <span>QR ID Terminal</span>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        Fast contactless Time-In and Time-Out using each employee's unique QR ID badge.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4 text-zinc-500" />
                        <span>Auto Computation</span>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        Automatic calculation of regular hours, late minutes, undertime, and overtime.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-banknotes" class="h-4 w-4 text-zinc-500" />
                        <span>Payroll Ready</span>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        Direct cut-off synchronization with KM100 semi-monthly payroll and DTR exports.
                    </p>
                </div>
            </div>

            @if (($context ?? 'admin') === 'admin')
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3 border-t border-gray-100 pt-6 dark:border-white/10">
                    <x-filament::button
                        tag="a"
                        href="{{ \App\Filament\Resources\WorkSchedules\WorkScheduleResource::getUrl('index') }}"
                        color="gray"
                        icon="heroicon-o-calendar-days"
                    >
                        Manage Work Schedules
                    </x-filament::button>
                    <x-filament::button
                        tag="a"
                        href="{{ \App\Filament\Pages\Attendance::getUrl() }}"
                        icon="heroicon-o-qr-code"
                    >
                        Open QR Scanner
                    </x-filament::button>
                </div>
            @else
                <div class="mt-8 border-t border-gray-100 pt-5 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                    You can view your personal QR ID badge anytime from
                    <strong class="font-medium text-gray-700 dark:text-gray-300">My Digital ID</strong>.
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
