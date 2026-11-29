<x-filament-panels::page>
    <div class="mx-auto max-w-4xl py-6">
        <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col items-center text-center">
                <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-50 text-primary-600 ring-1 ring-primary-500/20 dark:bg-primary-500/10 dark:text-primary-400">
                    <x-filament::icon
                        icon="heroicon-o-qr-code"
                        class="h-8 w-8"
                    />
                </div>

                <span class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-400 dark:ring-amber-500/20">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Coming Soon &bull; QR ID Integration in Progress
                </span>

                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                    QR ID Attendance Module
                </h2>

                <p class="mt-2 max-w-xl text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                    Daily Time Records (DTR) and live attendance logging are temporarily unavailable while our team completes the new <strong class="font-semibold text-gray-900 dark:text-white">ID QR Scanner</strong> integration.
                    Once finalized, employee punches will sync here automatically.
                </p>
            </div>

            <div class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-qr-code" class="h-4 w-4 text-primary-500" />
                        <span>QR ID Terminal</span>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        Fast contactless Time-In and Time-Out using each employee's unique QR ID badge.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4 text-primary-500" />
                        <span>Auto Computation</span>
                    </div>
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        Automatic calculation of regular hours, late minutes, undertime, and overtime.
                    </p>
                </div>

                <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4 dark:border-white/5 dark:bg-white/5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-gray-900 dark:text-white">
                        <x-filament::icon icon="heroicon-o-banknotes" class="h-4 w-4 text-primary-500" />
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
                        href="{{ \App\Filament\Resources\OvertimeRequests\OvertimeRequestResource::getUrl('index') }}"
                        color="gray"
                        icon="heroicon-o-clock"
                    >
                        View Overtime Requests
                    </x-filament::button>
                </div>
            @else
                <div class="mt-8 border-t border-gray-100 pt-5 text-center text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
                    You can still preview your personal <strong class="font-medium text-gray-700 dark:text-gray-300">My Attendance QR ID</strong> badge using the button in the top-right corner.
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
