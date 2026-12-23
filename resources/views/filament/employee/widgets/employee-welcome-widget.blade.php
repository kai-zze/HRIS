<x-filament-widgets::widget>
    @if ($this->employee)
        @php
            $summary = $this->portalSummary;
            $photoUrl = app(\App\Services\EmployeeIdCardService::class)->photoUrl($this->employee);
            $hour = now()->hour;
            $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
        @endphp
        <div class="space-y-4">
            <div class="relative overflow-hidden rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)]">
                <div class="flex flex-col gap-4 sm:gap-6 md:flex-row md:items-center md:justify-between">
                    <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                        @if ($photoUrl)
                            <img
                                src="{{ $photoUrl }}"
                                alt="{{ $this->employee->full_name }}"
                                class="h-14 w-14 shrink-0 rounded-xl border border-zinc-200 object-cover shadow-sm dark:border-zinc-700"
                            />
                        @else
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-zinc-800 text-xl font-bold text-white shadow-sm dark:bg-zinc-700">
                                {{ substr($this->employee->first_name, 0, 1) }}{{ substr($this->employee->last_name, 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold tracking-tight text-zinc-900 dark:text-white">
                                    {{ $greeting }}, {{ $this->employee->first_name }}
                                </h2>
                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 font-mono text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $this->employee->employee_number }}
                                </span>
                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    {{ $this->employee->entity->name }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $this->employee->position?->title ?? 'Employee' }} <span class="mx-1 text-zinc-300 dark:text-zinc-700">|</span> {{ $this->employee->department?->name ?? 'Staff' }} <span class="mx-1 text-zinc-300 dark:text-zinc-700">|</span> {{ now()->format('l, M j') }}
                            </p>
                        </div>
                    </div>

                    {{-- Quick Self-Service Action Shortcuts --}}
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ url('/portal/my-leave-requests/create') }}" wire:navigate class="km-brand-btn km-touch-target km-focus-ring inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold text-white shadow-sm transition hover:opacity-90 sm:flex-none">
                            <x-heroicon-m-calendar-days class="h-4 w-4" />
                            File Leave
                        </a>
                        <a href="{{ url('/portal/my-daily-time-records') }}" wire:navigate class="km-touch-target km-focus-ring inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-700 shadow-sm hover:bg-zinc-50 sm:flex-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                            <x-heroicon-m-clock class="h-4 w-4 text-zinc-500" />
                            My DTR / Attendance
                        </a>
                        <a href="{{ url('/portal/my-digital-id') }}" wire:navigate class="km-touch-target km-focus-ring inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-700 shadow-sm hover:bg-zinc-50 sm:flex-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                            <x-heroicon-m-identification class="h-4 w-4 text-zinc-500" />
                            My Digital ID
                        </a>
                        <a href="{{ url('/portal/my-payslips') }}" wire:navigate class="km-touch-target km-focus-ring inline-flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-xs font-semibold text-zinc-700 shadow-sm hover:bg-zinc-50 sm:flex-none dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700">
                            <x-heroicon-m-banknotes class="h-4 w-4 text-zinc-500" />
                            My Payslips
                        </a>
                    </div>
                </div>
            </div>

            {{-- 4-Card Personal Summary --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                <a href="{{ url('/portal/my-daily-time-records') }}" wire:navigate class="km-focus-ring rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)] dark:hover:border-[var(--km-border-strong)]">
                    <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Today&apos;s Attendance</p>
                    <p class="mt-1.5 font-mono text-lg font-bold tabular-nums text-zinc-900 dark:text-white">
                        @if ($summary['today_in'] && $summary['today_out'])
                            {{ $summary['today_in'] }} – {{ $summary['today_out'] }}
                        @elseif ($summary['today_in'])
                            In {{ $summary['today_in'] }}
                        @else
                            Not timed in yet
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ now()->format('M d, Y') }}</p>
                </a>

                <a href="{{ url('/portal/my-digital-id') }}" wire:navigate class="km-focus-ring rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)] dark:hover:border-[var(--km-border-strong)]">
                    <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">My Digital ID</p>
                    <p class="mt-1.5 font-mono text-lg font-bold text-zinc-900 dark:text-white">
                        {{ $this->employee->employee_number }}
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">View digital badge &amp; print CR80 card &rarr;</p>
                </a>

                <a href="{{ url('/portal/my-leave-requests') }}" wire:navigate class="km-focus-ring rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)] dark:hover:border-[var(--km-border-strong)]">
                    <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Leave Credits ({{ now()->year }})</p>
                    <p class="mt-1.5 text-lg font-bold tabular-nums text-zinc-900 dark:text-white">
                        {{ number_format($summary['leave_balance'], 1) }} days
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        @if (! empty($summary['leave_breakdown']))
                            {{ collect($summary['leave_breakdown'])->map(fn ($days, $code) => $code.' '.number_format($days, 1))->implode(' · ') }} &rarr;
                        @else
                            No leave credits on file &middot; File a request &rarr;
                        @endif
                    </p>
                </a>

                <a href="{{ url('/portal/my-payslips') }}" wire:navigate class="km-focus-ring rounded-xl border border-zinc-200 bg-white p-4 transition hover:border-zinc-300 dark:border-[var(--km-border)] dark:bg-[var(--km-surface)] dark:hover:border-[var(--km-border-strong)]">
                    <p class="text-xs font-medium uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Latest Payslip</p>
                    <p class="mt-1.5 font-mono text-lg font-bold tabular-nums text-zinc-900 dark:text-white">
                        @if ($summary['latest_net'] !== null)
                            &#8369;{{ number_format($summary['latest_net'], 2) }}
                        @else
                            No payslips yet
                        @endif
                    </p>
                    <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                        {{ $summary['latest_period'] ? "Cutoff {$summary['latest_period']}" : 'Payslips appear once HR releases them' }} &rarr;
                    </p>
                </a>
            </div>
        </div>
    @endif
</x-filament-widgets::widget>
