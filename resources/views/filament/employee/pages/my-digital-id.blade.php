<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex min-w-0 items-start gap-3 sm:items-center sm:gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                        <x-heroicon-o-identification class="h-6 w-6" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-zinc-900 dark:text-white">My Digital ID</h2>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            Your official company-issued identification card, QR verification code, and emergency information.
                        </p>
                    </div>
                </div>

                @if ($issuance)
                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('public.id.verify', ['token' => $issuance->verification_token]) }}"
                            target="_blank"
                            rel="noopener"
                            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700"
                        >
                            <x-heroicon-o-arrow-top-right-on-square class="h-4 w-4" />
                            Open verification page
                        </a>
                        <button
                            type="button"
                            x-data="{ downloading: false }"
                            x-on:click="if (downloading) return; downloading = true; $wire.download().finally(() => { downloading = false; })"
                            x-bind:disabled="downloading"
                            x-bind:aria-busy="downloading"
                            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-zinc-700 active:scale-[0.98] disabled:cursor-wait disabled:opacity-60 dark:bg-white dark:text-zinc-900 dark:hover:bg-zinc-200"
                        >
                            <span x-show="! downloading" class="inline-flex items-center gap-1.5">
                                <x-heroicon-o-document-arrow-down class="h-4 w-4" />
                                <span>Download PDF</span>
                            </span>
                            <span x-show="downloading" x-cloak class="inline-flex items-center gap-1.5">
                                <x-filament::loading-indicator class="h-4 w-4" />
                                <span>Generating PDF...</span>
                            </span>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        @if (! $employee)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-8 text-center dark:border-amber-900/40 dark:bg-amber-950/20">
                <x-heroicon-o-exclamation-triangle class="mx-auto mb-3 h-10 w-10 text-amber-500" />
                <p class="text-sm font-bold text-amber-900 dark:text-amber-200">No Employee Record Linked</p>
                <p class="mt-1 text-xs text-amber-700 dark:text-amber-300">
                    Your account is not yet linked to an employee profile. Please contact HR to complete your 201 file.
                </p>
            </div>
        @elseif (! $issuance)
            <div class="rounded-xl border border-zinc-200 bg-white p-10 text-center shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <x-heroicon-o-identification class="mx-auto mb-3 h-12 w-12 text-zinc-300 dark:text-zinc-600" />
                <p class="text-sm font-bold text-zinc-900 dark:text-white">Your ID card has not been issued yet</p>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                    Please contact HR to issue your company ID. Once issued, your digital card and QR verification code will appear here.
                </p>
            </div>
        @else
            @php
                $isWideLogo = in_array($employee->entity?->code, ['KNOAH', 'REDGOOSE'], true);
                $entityName = $employee->entity?->name ?? 'Corporate Group';
                $entityNameSize = mb_strlen($entityName) > 36 ? '9.4px' : '9.9px';
                $brandHex = \App\Enums\EntityCode::tryFrom((string) ($employee->entity?->code ?? ''))?->brandHex() ?? '#18181b';
                $cardName = $employee->card_display_name;
                $cardNameLength = mb_strlen($cardName);
                $cardNameSize = $cardNameLength > 34 ? '13px' : ($cardNameLength > 24 ? '15px' : '18px');
                $signatureUrl = app(\App\Services\EmployeeIdCardService::class)->signatureUrl($employee);
                $hrSignatureUrl = app(\App\Services\EmployeeIdCardService::class)->hrSignatureUrl($issuance);
            @endphp
            <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: center; gap: clamp(1.5rem, 4vw, 3rem);">
                {{-- Front --}}
                <div style="display: flex; flex-direction: column; align-items: center; width: 100%; max-width: 300px;">
                    <div style="margin-bottom: 10px; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #71717a;">
                        Front
                    </div>
                    <div style="width: 100%; min-height: 476px; overflow: hidden; border: 1px solid #e4e4e7; border-radius: 16px; background: #ffffff; color-scheme: only light; padding: 16px 14px 14px; box-shadow: 0 18px 40px rgba(24, 24, 27, 0.12); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            @if ($isWideLogo && $employee->entity?->logo_url)
                            <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
                                <img src="{{ $employee->entity->logo_url }}" alt="Company Logo" style="height: 26px; max-width: 145px; width: auto; object-fit: contain;">
                                @if ($employee->entity?->address)
                                    <div style="margin-top: 4px; font-size: 8.5px; line-height: 1.25; color: #71717a;">
                                        {{ $employee->entity->address }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <div style="display: flex; align-items: center; gap: 6px;">
                                @if ($employee->entity?->logo_url)
                                    <img src="{{ $employee->entity->logo_url }}" alt="Company Logo" style="width: 34px; height: 34px; object-fit: contain; flex: 0 0 auto;">
                                @else
                                    <div style="width: 34px; height: 34px; border-radius: 9999px; background: #18181b; color: #ffffff; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex: 0 0 auto;">
                                        {{ strtoupper(substr((string) ($employee->entity?->short_name ?? 'CO'), 0, 2)) }}
                                    </div>
                                @endif

                                <div style="min-width: 0; flex: 1;">
                                    <div style="font-size: {{ $entityNameSize }}; font-weight: 800; line-height: 1.2; letter-spacing: -0.025em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; color: #18181b;">
                                        {{ $entityName }}
                                    </div>
                                    @if ($employee->entity?->address)
                                        <div style="margin-top: 2px; font-size: 8px; line-height: 1.25; color: #71717a;">
                                            {{ $employee->entity->address }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
                            <div style="width: 128px; height: 128px; aspect-ratio: 1 / 1; overflow: hidden; border: 1px solid #e4e4e7; border-radius: 0; background: #f4f4f5; display: flex; align-items: center; justify-content: center;">
                                @if ($photoUrl)
                                    <img src="{{ $photoUrl }}" alt="Employee photo" style="width: 100%; height: 100%; aspect-ratio: 1 / 1; object-fit: cover; display: block;">
                                @else
                                    <span style="font-size: 34px; font-weight: 800; color: #71717a;">
                                        {{ strtoupper(substr((string) $employee->first_name, 0, 1).substr((string) $employee->last_name, 0, 1)) ?: 'ID' }}
                                    </span>
                                @endif
                            </div>

                            <div style="margin-top: 10px; font-size: {{ $cardNameSize }}; font-weight: 800; line-height: 1.15; color: #18181b; overflow-wrap: anywhere;">
                                {{ $cardName }}
                            </div>
                            <div style="margin-top: 5px; font-size: 8.5px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: #71717a;">
                                {{ strtoupper($issuance->card_type->shortLabel()) }} ID
                            </div>
                            <div style="margin-top: 2px; font-size: 13px; font-weight: 800; letter-spacing: 0.04em; color: #18181b;">
                                {{ $employee->employee_number }}
                            </div>
                            <div style="margin-top: 4px; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #52525b;">
                                {{ $employee->position?->title ?? 'Employee' }}
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: center; text-align: center; margin-bottom: 10px;">
                            <div style="width: 106px; height: 106px; border: 1px solid #e4e4e7; border-radius: 0; background: #ffffff; padding: 2px; display: flex; align-items: center; justify-content: center;">
                                <img src="{{ $qrCode }}" alt="Verification QR" style="width: 102px; height: 102px;">
                            </div>
                            @if ($issuance->expires_at)
                                <div style="margin-top: 5px; font-size: 8px; color: #71717a;">
                                    Valid until {{ $issuance->expires_at->format('M d, Y') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Back --}}
                <div style="display: flex; flex-direction: column; align-items: center; width: 100%; max-width: 300px;">
                    <div style="margin-bottom: 10px; font-size: 12px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #71717a;">
                        Back
                    </div>
                    <div style="width: 100%; min-height: 476px; overflow: hidden; border: 1px solid #e4e4e7; border-radius: 16px; background: #ffffff; color-scheme: only light; padding: 16px 14px 14px; box-shadow: 0 18px 40px rgba(24, 24, 27, 0.12); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            @if ($isWideLogo && $employee->entity?->logo_url)
                                <div style="display: flex; flex-direction: column; align-items: center; text-align: center;">
                                    <img src="{{ $employee->entity->logo_url }}" alt="Company Logo" style="height: 26px; max-width: 145px; width: auto; object-fit: contain;">
                                    @if ($employee->entity?->address)
                                        <div style="margin-top: 4px; font-size: 8.5px; line-height: 1.25; color: #71717a;">
                                            {{ $employee->entity->address }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    @if ($employee->entity?->logo_url)
                                        <img src="{{ $employee->entity->logo_url }}" alt="Company Logo" style="width: 34px; height: 34px; object-fit: contain; flex: 0 0 auto;">
                                    @else
                                        <div style="width: 34px; height: 34px; border-radius: 9999px; background: #18181b; color: #ffffff; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex: 0 0 auto;">
                                            {{ strtoupper(substr((string) ($employee->entity?->short_name ?? 'CO'), 0, 2)) }}
                                        </div>
                                    @endif

                                    <div style="min-width: 0; flex: 1;">
                                        <div style="font-size: {{ $entityNameSize }}; font-weight: 800; line-height: 1.2; letter-spacing: -0.025em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-transform: uppercase; color: #18181b;">
                                            {{ $entityName }}
                                        </div>
                                        @if ($employee->entity?->address)
                                            <div style="margin-top: 2px; font-size: 8px; line-height: 1.25; color: #71717a;">
                                                {{ $employee->entity->address }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div style="margin-top: 14px; padding-bottom: 6px; border-bottom: 1.5px solid #3f3f46; font-size: 13px; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; color: #18181b;">
                                Employee Details
                            </div>

                            <table style="width: 100%; margin-top: 10px; border-collapse: collapse; font-size: 9.5px; line-height: 1.4;">
                                <tr>
                                    <td style="width: 96px; padding: 4px 0; color: #71717a; vertical-align: top;">Date Hired</td>
                                    <td style="width: 10px; padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">{{ $employee->date_hired?->format('M d, Y') ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">Employment</td>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">{{ $employee->employment_status?->getLabel() ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">Issued</td>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">{{ $issuance->issued_at->format('M d, Y') }}</td>
                                </tr>
                                @if ($issuance->expires_at)
                                    <tr>
                                        <td style="padding: 4px 0; color: #71717a; vertical-align: top;">Expires</td>
                                        <td style="padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                        <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">{{ $issuance->expires_at->format('M d, Y') }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">Emergency Contact</td>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">
                                        @if ($emergencyContact)
                                            {{ $emergencyContact->name }} ({{ $emergencyContact->relationship }})
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">Emergency No.</td>
                                    <td style="padding: 4px 0; color: #71717a; vertical-align: top;">:</td>
                                    <td style="padding: 4px 0; font-weight: 700; color: #18181b; vertical-align: top;">
                                        @if ($emergencyContact)
                                            {{ $emergencyContact->contact_number }}
                                            @if ($emergencyContact->alternate_contact)
                                                <br>{{ $emergencyContact->alternate_contact }}
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>

                        <div>
                            <div style="margin-bottom: 12px; display: flex; align-items: flex-end; gap: 22px;">
                                <div style="flex: 1;">
                                    <div style="height: 26px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 2px;">
                                        @if ($signatureUrl)
                                            <img src="{{ $signatureUrl }}" alt="Employee signature" style="max-height: 24px; max-width: 100%; object-fit: contain; mix-blend-mode: multiply;">
                                        @endif
                                    </div>
                                    <div style="border-top: 1px solid #a1a1aa; padding-top: 4px; font-size: 7.5px; text-align: center; color: #71717a;">Employee signature</div>
                                </div>
                                <div style="flex: 1;">
                                    <div style="height: 26px; display: flex; align-items: flex-end; justify-content: center; margin-bottom: 2px;">
                                        @if ($hrSignatureUrl)
                                            <img src="{{ $hrSignatureUrl }}" alt="Authorized HR signature" style="max-height: 24px; max-width: 100%; object-fit: contain; mix-blend-mode: multiply;">
                                        @endif
                                    </div>
                                    <div style="border-top: 1px solid #a1a1aa; padding-top: 4px; font-size: 7.5px; text-align: center; color: #71717a;">Authorized HR</div>
                                </div>
                            </div>

                            <div style="border-top: 1px solid #d4d4d8; padding-top: 8px; font-size: 7.5px; line-height: 1.35; color: #71717a; text-align: center;">
                                This ID card is the property of {{ $employee->entity?->name ?? 'Corporate Group' }}. If found, please return it to the HR office.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="text-sm font-bold text-zinc-900 dark:text-white">
                            {{ $issuance->card_type->getLabel() }} &bull; {{ $issuance->serial_number }}
                        </div>
                        <div class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
                            Issued {{ $issuance->issued_at->format('F d, Y') }}
                            @if ($issuance->expires_at)
                                &bull; valid until {{ $issuance->expires_at->format('F d, Y') }}
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @php
                            $statusClasses = $issuance->isActive()
                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300'
                                : ($issuance->isExpired()
                                    ? 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'
                                    : 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300');
                        @endphp
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold uppercase tracking-wide {{ $statusClasses }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $issuance->isExpired() ? 'Expired' : $issuance->status->getLabel() }}
                        </span>
                    </div>
                </div>

                <p class="mt-4 text-xs leading-relaxed text-zinc-500 dark:text-zinc-400">
                    This digital ID is read-only. If any information is incorrect or your card is lost, please contact HR for a replacement.
                    Your QR code supports attendance scanning and public identity verification.
                </p>
            </div>
        @endif
    </div>
</x-filament-panels::page>
