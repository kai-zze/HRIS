<div class="flex flex-col items-center justify-center p-4 text-center">
    <div class="w-full max-w-sm rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        {{-- Entity Header --}}
        <div class="flex items-center justify-between border-b border-zinc-100 pb-4 dark:border-zinc-800">
            <div class="flex items-center gap-2.5 text-left">
                @if ($employee->entity?->logo_path && file_exists(public_path($employee->entity->logo_path)))
                    <img src="{{ asset($employee->entity->logo_path) }}" alt="{{ $employee->entity->short_name }}" class="h-8 w-8 rounded-md object-contain" />
                @else
                    <div class="flex h-8 w-8 items-center justify-center rounded-md bg-orange-500 font-bold text-white text-xs">
                        {{ substr($employee->entity?->short_name ?? 'KM', 0, 2) }}
                    </div>
                @endif
                <div>
                    <h3 class="text-xs font-bold text-zinc-900 dark:text-white uppercase tracking-wider">
                        {{ $employee->entity?->name ?? 'KM100 Corporate Group' }}
                    </h3>
                    <p class="text-[10px] text-zinc-500 dark:text-zinc-400">Official Employee QR Attendance Badge</p>
                </div>
            </div>
            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                Active ID
            </span>
        </div>

        {{-- QR Code Display --}}
        <div class="my-5 flex flex-col items-center justify-center">
            <div class="relative rounded-xl border-2 border-dashed border-zinc-300 bg-white p-3 shadow-inner dark:border-zinc-700 dark:bg-white">
                <img src="{{ $qrCode }}" alt="Employee QR ID {{ $employee->employee_number }}" class="h-48 w-48 object-contain" />
            </div>
            <p class="mt-3 font-mono text-sm font-bold tracking-widest text-zinc-900 dark:text-zinc-100">
                {{ $employee->employee_number }}
            </p>
        </div>

        {{-- Employee Info --}}
        <div class="rounded-xl bg-zinc-50 p-3.5 text-left dark:bg-zinc-800/60">
            <div class="font-bold text-sm text-zinc-900 dark:text-zinc-100">
                {{ $employee->full_name }}
            </div>
            <div class="text-xs text-zinc-600 dark:text-zinc-400 mt-0.5">
                {{ $employee->position?->name ?? 'Staff' }} • {{ $employee->department?->name ?? 'General' }}
            </div>
        </div>

        {{-- Station Coming Soon Notice --}}
        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-left dark:border-amber-900/50 dark:bg-amber-950/20">
            <div class="flex items-center gap-2 text-amber-800 dark:text-amber-300">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM14.625 3.75c-.621 0-1.125.504-1.125 1.125v4.5c0 .621.504 1.125 1.125 1.125h4.5c.621 0 1.125-.504 1.125-1.125v-4.5c0-.621-.504-1.125-1.125-1.125h-4.5ZM17.25 14.625v2.25m0 0v2.25m0-2.25h2.25m-2.25 0h-2.25M14.625 17.25h-2.25m4.5-4.5v-2.25" />
                </svg>
                <span class="text-xs font-bold">QR Scanner Station Coming Soon</span>
            </div>
            <p class="mt-1 text-[11px] text-amber-700 dark:text-amber-400/90 leading-normal">
                Present this digital QR badge or your printed company ID to the optical kiosk once physical QR timeclock stations are activated.
            </p>
        </div>
    </div>
</div>
