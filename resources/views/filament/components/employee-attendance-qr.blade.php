@php
    $isWideLogo = in_array($employee->entity?->code, ['KNOAH', 'REDGOOSE'], true);
    $entityName = $employee->entity?->name ?? 'Corporate Group';
    $entityNameSize = mb_strlen($entityName) > 36 ? '8.5px' : '9px';
    $logoUrl = $employee->entity?->logo_url;

    $photoUrl = app(\App\Services\EmployeeIdCardService::class)->photoUrl($employee);
    $initials = strtoupper(substr($employee->first_name ?? '', 0, 1).substr($employee->last_name ?? '', 0, 1));
    $cardName = $employee->card_display_name ?? trim("{$employee->first_name} {$employee->last_name}");
    $cardNameLength = mb_strlen($cardName);
    $cardNameSize = $cardNameLength > 34 ? '12px' : ($cardNameLength > 24 ? '14px' : '16px');
    $roleLabel = $employee->position?->title
        ?? $employee->position?->name
        ?? $employee->user?->getRoleNames()->first()
        ?? 'Employee';
@endphp

<div class="flex flex-col items-center justify-center p-2 text-center">
    {{-- Portrait ID Card matching My Digital ID Front --}}
    <div
        id="employee-id-badge"
        style="width: min(270px, 100%); min-height: 428px; overflow: hidden; border: 1px solid #e4e4e7; border-radius: 16px; background: #ffffff; color-scheme: only light; padding: 14px 12px 12px; box-shadow: 0 14px 32px rgba(24, 24, 27, 0.1); display: flex; flex-direction: column; justify-content: space-between; text-align: left;"
    >
        <div>
            @if ($isWideLogo && $logoUrl)
                <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
                    <img src="{{ $logoUrl }}" alt="Company Logo" style="height: 24px; max-width: 135px; width: auto; object-fit: contain;">
                    @if ($employee->entity?->address)
                        <div style="margin-top: 4px; font-size: 8px; line-height: 1.25; color: #71717a;">
                            {{ $employee->entity->address }}
                        </div>
                    @endif
                </div>
            @else
                <div style="display: flex; align-items: center; gap: 6px;">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Company Logo" style="width: 32px; height: 32px; object-fit: contain; flex: 0 0 auto;">
                    @else
                        <div style="width: 32px; height: 32px; border-radius: 9999px; background: #18181b; color: #ffffff; font-size: 10px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex: 0 0 auto;">
                            {{ strtoupper(substr((string) ($employee->entity?->short_name ?? 'CO'), 0, 2)) }}
                        </div>
                    @endif

                    <div style="min-width: 0; flex: 1;">
                        <div style="font-size: {{ $entityNameSize }}; font-weight: 800; line-height: 1.2; letter-spacing: -0.025em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; color: #18181b;">
                            {{ $entityName }}
                        </div>
                        @if ($employee->entity?->address)
                            <div style="margin-top: 2px; font-size: 7.5px; line-height: 1.25; color: #71717a;">
                                {{ $employee->entity->address }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
            <div style="width: 112px; height: 112px; aspect-ratio: 1 / 1; overflow: hidden; border: 1px solid #e4e4e7; border-radius: 0; background: #f4f4f5; display: flex; align-items: center; justify-content: center;">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $employee->full_name }}" style="width: 100%; height: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block;">
                @else
                    <span style="font-size: 30px; font-weight: 800; color: #71717a;">
                        {{ $initials ?: 'ID' }}
                    </span>
                @endif
            </div>

            <div style="margin-top: 10px; font-size: {{ $cardNameSize }}; font-weight: 800; line-height: 1.15; color: #18181b; overflow-wrap: anywhere;">
                {{ $cardName }}
            </div>
            <div style="margin-top: 4px; font-size: 8.5px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: #71717a;">
                Employee ID
            </div>
            <div style="margin-top: 2px; font-size: 13px; font-weight: 800; letter-spacing: 0.03em; color: #18181b;">
                {{ $employee->employee_number }}
            </div>
            <div style="margin-top: 4px; font-size: 9px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #3f3f46;">
                {{ $roleLabel }}
            </div>
        </div>

        <div style="display: flex; justify-content: center;">
            <div style="display: inline-block; padding: 6px; border: 1px solid #e4e4e7; background: #ffffff;">
                <img src="{{ $qrCode }}" alt="Employee QR ID {{ $employee->employee_number }}" style="width: 82px; height: 82px; display: block;">
            </div>
        </div>
    </div>

    {{-- Download / Print Actions --}}
    <div class="id-badge-actions mt-4 flex flex-wrap items-center justify-center gap-2 print:hidden">
        <a
            href="{{ $qrCode }}"
            download="{{ $employee->employee_number }}-QR.svg"
            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-800 transition hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:hover:bg-zinc-700"
        >
            Download QR
        </a>
        <a
            href="{{ route('employee.attendance-badge.pdf', ['employeeId' => $employee->id]) }}"
            target="_blank"
            rel="noopener"
            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-zinc-800 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-zinc-200"
        >
            Print Badge
        </a>
    </div>
</div>
