@php
    $logoUrl = null;
    $rawLogo = $employee->entity?->logo_path;
    if ($rawLogo) {
        if (file_exists(public_path($rawLogo))) {
            $logoUrl = asset($rawLogo);
        } elseif (file_exists(public_path('storage/'.$rawLogo))) {
            $logoUrl = asset('storage/'.$rawLogo);
        } elseif (file_exists(public_path('images/entities/'.basename($rawLogo)))) {
            $logoUrl = asset('images/entities/'.basename($rawLogo));
        }
    }

    $photoUrl = $employee->getFirstMediaUrl('avatar', 'optimized')
        ?: $employee->getFirstMediaUrl('avatar');
    if (! $photoUrl && $employee->photo_path) {
        if (file_exists(public_path($employee->photo_path))) {
            $photoUrl = asset($employee->photo_path);
        } elseif (file_exists(public_path('storage/'.$employee->photo_path))) {
            $photoUrl = asset('storage/'.$employee->photo_path);
        }
    }

    $initials = strtoupper(substr($employee->first_name ?? '', 0, 1).substr($employee->last_name ?? '', 0, 1));
    $roleLabel = $employee->position?->name
        ?? $employee->user?->getRoleNames()->first()
        ?? 'Employee';
@endphp

<style>
    #id-badge-print-host {
        display: none;
    }

    @media print {
        @page {
            size: 54mm 85.6mm;
            margin: 0;
        }

        html,
        body {
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
        }

        body > * {
            display: none !important;
        }

        body > #id-badge-print-host {
            display: block !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        #id-badge-print-host > div {
            width: 54mm !important;
            height: 85.6mm !important;
            min-height: 0 !important;
            margin: 0 !important;
            border: 1px solid #d4d4d8 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            background: #ffffff !important;
        }

        #id-badge-print-host,
        #id-badge-print-host * {
            color: #18181b !important;
            background-color: transparent !important;
            border-color: #d4d4d8 !important;
            box-shadow: none !important;
        }
    }
</style>

<div class="flex flex-col items-center justify-center p-2 text-center">
    {{-- Standard Portrait ID Card Size (CR80: 54mm x 85.6mm) --}}
    <div
        id="employee-id-badge"
        class="mx-auto flex h-[85.6mm] w-[54mm] shrink-0 flex-col overflow-hidden rounded-xl border border-zinc-300 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-900"
    >
        {{-- 1. Top: Employee's Company Logo (Left) & Company Name (Right, 1 line) --}}
        <div class="flex items-center justify-between gap-1.5 border-b border-zinc-200 bg-zinc-50 px-2 py-1.5 text-left dark:border-zinc-800 dark:bg-zinc-800/70">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $employee->entity?->short_name }}" class="h-6 w-6 shrink-0 object-contain" />
            @else
                <div class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-zinc-900 text-[8px] font-bold text-white">
                    {{ substr($employee->entity?->short_name ?? 'CO', 0, 2) }}
                </div>
            @endif
            <h3 class="line-clamp-2 flex-1 text-right text-[7px] font-bold uppercase leading-[1.15] tracking-tight text-zinc-900 dark:text-white">
                {{ $employee->entity?->name ?? 'KM100 Corporate Group' }}
            </h3>
        </div>

        <div class="flex flex-1 flex-col items-center justify-between px-2 py-2">
            {{-- 2. Below Logo/Name: Employee Photo --}}
            <div class="h-14 w-14 overflow-hidden rounded-lg border-2 border-zinc-200 bg-zinc-100 shadow-xs dark:border-zinc-700 dark:bg-zinc-800">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $employee->full_name }}" class="h-full w-full object-cover" />
                @else
                    <div class="flex h-full w-full items-center justify-center text-sm font-bold text-zinc-500 dark:text-zinc-300">
                        {{ $initials ?: 'ID' }}
                    </div>
                @endif
            </div>

            {{-- 3. Below Photo: Employee Name & 4. Role --}}
            <div class="mt-1">
                <h4 class="text-[10px] font-bold leading-tight text-zinc-900 dark:text-white">
                    {{ $employee->first_name }} {{ $employee->last_name }}
                </h4>
                <p class="mt-0.5 text-[8px] font-semibold uppercase tracking-wide text-zinc-600 dark:text-zinc-400">
                    {{ $roleLabel }}
                </p>
                @if ($employee->department?->name)
                    <p class="text-[7px] text-zinc-500 dark:text-zinc-400">
                        {{ $employee->department->name }}
                    </p>
                @endif
            </div>

            {{-- 5. Below Role: QR Code --}}
            <div class="mt-1.5 flex flex-col items-center">
                <div class="rounded-md border border-zinc-200 bg-white p-1 shadow-inner dark:border-zinc-700">
                    <img src="{{ $qrCode }}" alt="Employee QR ID {{ $employee->employee_number }}" class="h-20 w-20 object-contain" />
                </div>
                <p class="mt-1 font-mono text-[8px] font-bold tracking-widest text-zinc-800 dark:text-zinc-200">
                    {{ $employee->employee_number }}
                </p>
            </div>
        </div>
    </div>

    {{-- Download / Print Actions (hidden on print) --}}
    <div class="id-badge-actions mt-3 flex items-center justify-center gap-2 print:hidden">
        <a
            href="{{ $qrCode }}"
            download="{{ $employee->employee_number }}-QR.svg"
            class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-800 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
        >
            Download QR
        </a>
        <a
            href="{{ route('employee.attendance-badge.pdf', ['employeeId' => $employee->id]) }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
        >
            Print Badge
        </a>
    </div>
</div>
