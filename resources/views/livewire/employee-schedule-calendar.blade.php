<div class="space-y-6">
    {{-- Base / Default Schedule Bar --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    Base Work Schedule
                </p>
                <p class="mt-1 text-base font-semibold text-slate-900 dark:text-white">
                    @if ($this->fallbackSchedule)
                        {{ $this->fallbackSchedule->name }}
                        <span class="font-normal text-slate-500 dark:text-slate-400">
                            ({{ \Carbon\Carbon::parse($this->fallbackSchedule->time_in)->format('g:i A') }} – {{ \Carbon\Carbon::parse($this->fallbackSchedule->time_out)->format('g:i A') }})
                        </span>
                    @else
                        Entity Default
                    @endif
                </p>
            </div>

            @if ($this->canManage)
                <form wire:submit="saveBaseSchedule" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div>
                        <label for="base-schedule-select" class="mb-1 block text-xs font-medium text-slate-600 dark:text-slate-300">
                            Assign Base Schedule
                        </label>
                        <select
                            id="base-schedule-select"
                            wire:model.live="baseScheduleId"
                            class="block w-full min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 sm:w-72 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="">Select work schedule...</option>
                            @foreach ($this->availableSchedules as $schedule)
                                <option value="{{ $schedule->id }}">
                                    {{ $schedule->name }} ({{ \Carbon\Carbon::parse($schedule->time_in)->format('g:i A') }} – {{ \Carbon\Carbon::parse($schedule->time_out)->format('g:i A') }})
                                </option>
                            @endforeach
                            <option value="custom">+ Custom Work Schedule...</option>
                        </select>
                        @error('baseScheduleId')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-filament::button type="submit">
                        Save Base
                    </x-filament::button>
                </form>
            @endif
        </div>

        @if ($this->canManage && $baseScheduleId === 'custom')
            <div class="mt-4 grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50/80 p-3 sm:grid-cols-2 lg:grid-cols-6 dark:border-white/10 dark:bg-gray-800/60">
                <div class="lg:col-span-2">
                    <label for="base-custom-template-select" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Shift Template
                    </label>
                    <select
                        id="base-custom-template-select"
                        wire:model.live="baseCustomTemplate"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                        @foreach ($this->shiftTemplateOptions as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                        <option value="custom">Custom Schedule</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="base-custom-schedule-name" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Custom Schedule Name <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="base-custom-schedule-name"
                        type="text"
                        wire:model="baseCustomName"
                        placeholder="e.g. Opening, Mid Shift, Custom"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                    @error('baseCustomName')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="base-custom-time-in" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Time In <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="base-custom-time-in"
                        type="time"
                        wire:model="baseCustomTimeIn"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                </div>

                <div>
                    <label for="base-custom-time-out" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Time Out <span class="text-red-500">*</span>
                    </label>
                    <input
                        id="base-custom-time-out"
                        type="time"
                        wire:model="baseCustomTimeOut"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                </div>

                <div>
                    <label for="base-custom-break" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Break (mins)
                    </label>
                    <input
                        id="base-custom-break"
                        type="number"
                        min="0"
                        max="240"
                        wire:model="baseCustomBreakMinutes"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                </div>

                <div>
                    <label for="base-custom-grace" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Grace (mins)
                    </label>
                    <input
                        id="base-custom-grace"
                        type="number"
                        min="0"
                        max="120"
                        wire:model="baseCustomGraceMinutes"
                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                    >
                </div>

                <div class="sm:col-span-2 lg:col-span-4">
                    <span class="mb-1.5 block text-xs font-medium text-slate-700 dark:text-slate-300">
                        Working Days
                    </span>
                    <div class="flex flex-wrap gap-3">
                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $dayKey => $dayLabel)
                            <label class="inline-flex items-center gap-1 text-xs text-slate-700 dark:text-slate-300">
                                <input
                                    type="checkbox"
                                    value="{{ $dayKey }}"
                                    wire:model="baseCustomWorkingDays"
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                >
                                <span>{{ $dayLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('baseCustomWorkingDays')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {{-- Interactive Monthly Calendar --}}
        <div class="{{ $this->canManage ? 'lg:col-span-8' : 'lg:col-span-12' }} rounded-xl border border-slate-200 bg-white p-3 shadow-xs sm:p-4 dark:border-white/10 dark:bg-gray-900">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                        {{ $monthLabel }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        @if ($this->canManage)
                            Click any date to schedule a shift in advance.
                        @else
                            Monthly shift calendar
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        wire:click="previousMonth"
                        class="km-touch-target km-focus-ring rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-gray-800 dark:text-slate-200 dark:hover:bg-gray-700"
                    >
                        &larr; Prev
                    </button>
                    <button
                        type="button"
                        wire:click="goToToday"
                        class="km-touch-target km-focus-ring rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-gray-800 dark:text-slate-200 dark:hover:bg-gray-700"
                    >
                        Today
                    </button>
                    <button
                        type="button"
                        wire:click="nextMonth"
                        class="km-touch-target km-focus-ring rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-gray-800 dark:text-slate-200 dark:hover:bg-gray-700"
                    >
                        Next &rarr;
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto overscroll-x-contain">
                <div class="min-w-[540px] sm:min-w-[640px]">
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                <div class="py-1.5">Sun</div>
                <div class="py-1.5">Mon</div>
                <div class="py-1.5">Tue</div>
                <div class="py-1.5">Wed</div>
                <div class="py-1.5">Thu</div>
                <div class="py-1.5">Fri</div>
                <div class="py-1.5">Sat</div>
            </div>

            <div class="relative mt-1 grid grid-cols-7 gap-1.5">
                <div
                    wire:loading.grid
                    wire:target="previousMonth,nextMonth,goToToday"
                    aria-hidden="true"
                    class="absolute inset-0 z-10 grid grid-cols-7 gap-1.5 rounded-lg bg-white/85 backdrop-blur-[1px] dark:bg-gray-900/85"
                >
                    @for ($s = 0; $s < 35; $s++)
                        <div class="flex min-h-16 flex-col justify-between rounded-lg border border-slate-200/80 bg-white p-2 sm:min-h-20 dark:border-white/10 dark:bg-gray-900">
                            <div class="km-skel h-5 w-5 rounded-full"></div>
                            <div class="space-y-1.5">
                                <div class="km-skel h-2.5 w-3/4 rounded"></div>
                                <div class="km-skel h-2 w-1/2 rounded"></div>
                            </div>
                        </div>
                    @endfor
                </div>
                @foreach ($this->calendarDays as $cell)
                    <button
                        type="button"
                        @if ($this->canManage) wire:click="selectDate('{{ $cell['date'] }}')" @endif
                        @class([
                            'km-focus-ring flex min-h-16 flex-col justify-between rounded-lg border p-1.5 text-left transition sm:min-h-20 sm:p-2',
                            'bg-white dark:bg-gray-900' => $cell['inMonth'],
                            'bg-slate-50/70 opacity-55 dark:bg-gray-950/50' => ! $cell['inMonth'],
                            'border-primary-500 ring-2 ring-primary-500/25' => $cell['isSelected'] && $this->canManage,
                            'border-slate-200 dark:border-white/10 hover:border-slate-300 dark:hover:border-white/25' => ! ($cell['isSelected'] && $this->canManage),
                        ])
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span @class([
                                'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold tabular-nums',
                                'bg-primary-600 text-white' => $cell['isToday'],
                                'text-slate-800 dark:text-slate-200' => ! $cell['isToday'],
                            ])>
                                {{ $cell['day'] }}
                            </span>
                            @if ($cell['isOverride'])
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                                    Scheduled
                                </span>
                            @endif
                        </div>

                        <div class="mt-1.5 space-y-0.5">
                            @if ($cell['isWorkingDay'])
                                <p @class([
                                    'truncate text-[11px] font-semibold',
                                    'text-amber-700 dark:text-amber-300' => $cell['isOverride'],
                                    'text-slate-700 dark:text-slate-200' => ! $cell['isOverride'],
                                ]) title="{{ $cell['scheduleName'] }}">
                                    {{ $cell['scheduleName'] }}
                                </p>
                                @if ($cell['timeLabel'])
                                    <p class="truncate font-mono text-[10px] text-slate-500 dark:text-slate-400">
                                        {{ $cell['timeLabel'] }}
                                    </p>
                                @endif
                            @else
                                <p class="text-[11px] font-medium text-slate-600 dark:text-slate-400">
                                    Rest Day
                                </p>
                            @endif
                        </div>
                    </button>
                @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Schedule in Advance Form --}}
        @if ($this->canManage)
            <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    Schedule in Advance
                </h3>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Assign a shift for a specific date, date range, or ongoing future date.
                </p>

                <form wire:submit="saveAdvanceSchedule" class="mt-4 space-y-3.5">
                    <div>
                        <label for="advance-schedule-select" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                            Work Schedule <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="advance-schedule-select"
                            wire:model.live="advanceScheduleId"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            required
                        >
                            <option value="">Select shift...</option>
                            @foreach ($this->availableSchedules as $schedule)
                                <option value="{{ $schedule->id }}">
                                    {{ $schedule->name }} ({{ \Carbon\Carbon::parse($schedule->time_in)->format('g:i A') }} – {{ \Carbon\Carbon::parse($schedule->time_out)->format('g:i A') }})
                                </option>
                            @endforeach
                            <option value="custom">+ Custom Work Schedule...</option>
                        </select>
                        @error('advanceScheduleId')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($advanceScheduleId === 'custom')
                        <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50/80 p-3 dark:border-white/10 dark:bg-gray-800/60">
                            <div>
                                <label for="custom-template-select" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    Shift Template
                                </label>
                                <select
                                    id="custom-template-select"
                                    wire:model.live="customTemplate"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                >
                                    @foreach ($this->shiftTemplateOptions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                    <option value="custom">Custom Schedule</option>
                                </select>
                            </div>

                            <div>
                                <label for="custom-schedule-name" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    Custom Schedule Name <span class="text-red-500">*</span>
                                </label>
                                <input
                                    id="custom-schedule-name"
                                    type="text"
                                    wire:model="customName"
                                    placeholder="e.g. Special Shift, Half Day"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                    required
                                >
                                @error('customName')
                                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-2">
                                <div>
                                    <label for="custom-time-in" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                        Time In <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="custom-time-in"
                                        type="time"
                                        wire:model="customTimeIn"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                        required
                                    >
                                </div>
                                <div>
                                    <label for="custom-time-out" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                        Time Out <span class="text-red-500">*</span>
                                    </label>
                                    <input
                                        id="custom-time-out"
                                        type="time"
                                        wire:model="customTimeOut"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                        required
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-2.5 min-[420px]:grid-cols-2">
                                <div>
                                    <label for="custom-break" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                        Break (mins)
                                    </label>
                                    <input
                                        id="custom-break"
                                        type="number"
                                        min="0"
                                        max="240"
                                        wire:model="customBreakMinutes"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                    >
                                </div>
                                <div>
                                    <label for="custom-grace" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                        Grace (mins)
                                    </label>
                                    <input
                                        id="custom-grace"
                                        type="number"
                                        min="0"
                                        max="120"
                                        wire:model="customGraceMinutes"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-900 dark:text-white"
                                    >
                                </div>
                            </div>

                            <div>
                                <span class="mb-1.5 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                    Working Days
                                </span>
                                <div class="flex flex-wrap gap-2">
                                    @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $dayKey => $dayLabel)
                                        <label class="inline-flex items-center gap-1 text-xs text-slate-700 dark:text-slate-300">
                                            <input
                                                type="checkbox"
                                                value="{{ $dayKey }}"
                                                wire:model="customWorkingDays"
                                                class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                            >
                                            <span>{{ $dayLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('customWorkingDays')
                                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 gap-3 min-[420px]:grid-cols-2">
                        <div>
                            <label for="effective-from" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                From Date <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="effective-from"
                                type="date"
                                wire:model="effectiveFrom"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                required
                            >
                            @error('effectiveFrom')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="effective-until" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                                Until Date
                            </label>
                            <input
                                id="effective-until"
                                type="date"
                                wire:model="effectiveUntil"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            >
                            @error('effectiveUntil')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="schedule-notes" class="mb-1 block text-xs font-medium text-slate-700 dark:text-slate-300">
                            Notes (Optional)
                        </label>
                        <input
                            id="schedule-notes"
                            type="text"
                            wire:model="notes"
                            placeholder="e.g. Weekend rotation, Holiday coverage"
                            class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                        @error('notes')
                            <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-filament::button type="submit" class="w-full">
                        Save Advance Schedule
                    </x-filament::button>
                </form>
            </div>
        @endif
    </div>

    {{-- Upcoming & Scheduled Assignments --}}
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
            Scheduled Shift Overrides
        </h3>

        @if ($this->assignments->isEmpty())
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                No advance schedule overrides yet. All dates use the base work schedule.
            </p>
        @else
            <div class="km-table-scroll mt-3">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500 dark:border-white/10 dark:text-slate-400">
                            <th class="py-2 pr-4">Work Schedule</th>
                            <th class="py-2 pr-4">Effective From</th>
                            <th class="py-2 pr-4">Effective Until</th>
                            <th class="py-2 pr-4">Notes</th>
                            @if ($this->canManage)
                                <th class="py-2 text-right">Action</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        @foreach ($this->assignments as $assignment)
                            <tr>
                                <td class="py-2.5 pr-4 font-semibold text-slate-900 dark:text-white">
                                    {{ $assignment->workSchedule?->name ?? '—' }}
                                    @if ($assignment->workSchedule)
                                        <span class="font-normal text-slate-500 dark:text-slate-400">
                                            ({{ \Carbon\Carbon::parse($assignment->workSchedule->time_in)->format('g:i A') }} – {{ \Carbon\Carbon::parse($assignment->workSchedule->time_out)->format('g:i A') }})
                                        </span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ $assignment->effective_from->format('M d, Y') }}
                                </td>
                                <td class="py-2.5 pr-4 font-mono text-xs text-slate-700 dark:text-slate-300">
                                    {{ $assignment->effective_until ? $assignment->effective_until->format('M d, Y') : 'Ongoing' }}
                                </td>
                                <td class="py-2.5 pr-4 text-slate-600 dark:text-slate-400">
                                    {{ $assignment->notes ?: '—' }}
                                </td>
                                @if ($this->canManage)
                                    <td class="py-2.5 text-right">
                                        <button
                                            type="button"
                                            wire:click="deleteAssignment({{ $assignment->id }})"
                                            class="km-touch-target km-focus-ring px-2 text-xs font-semibold text-red-600 hover:underline dark:text-red-400"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
