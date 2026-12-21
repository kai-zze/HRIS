@php
    $record = $getRecord();
    $media = $record && method_exists($record, 'getFirstMedia') ? $record->getFirstMedia('document') : null;
    $hasFile = $record && ($media !== null || filled($record->file_path));
    $mimeOrName = $record ? strtolower((string) ($media?->mime_type ?? $record->file_name ?? $record->file_path ?? '')) : '';
    $isPdf = str_contains($mimeOrName, 'pdf');
    $viewUrl = $hasFile ? route('employee.document.view', $isPdf ? ['document' => $record, 'pdf' => 1] : $record) : null;
    $downloadUrl = $hasFile ? route('employee.document.view', ['document' => $record, 'download' => 1]) : null;
@endphp

@if ($hasFile)
    <div class="inline-flex items-center justify-end gap-4">
        <a
            href="{{ $viewUrl }}"
            title="{{ $record->title ?: 'Document' }}"
            data-km-doc-url="{{ $viewUrl }}"
            data-km-doc-download="{{ $downloadUrl }}"
            data-km-doc-title="{{ $record->title ?: 'Document' }}"
            data-km-doc-pdf="{{ $isPdf ? '1' : '0' }}"
            class="km-doc-view-link km-touch-target km-focus-ring inline-flex items-center gap-1.5 px-1 text-sm font-semibold text-zinc-600 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white"
        >
            <x-heroicon-m-eye class="h-4 w-4 shrink-0" />
            <span>View</span>
        </a>
        <a
            href="{{ $downloadUrl }}"
            class="km-touch-target km-focus-ring inline-flex items-center gap-1.5 px-1 text-sm font-semibold text-zinc-600 transition hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-white"
        >
            <x-heroicon-m-arrow-down-tray class="h-4 w-4 shrink-0" />
            <span>Download</span>
        </a>
    </div>
@else
    <span class="text-xs text-zinc-500 dark:text-zinc-400">No file</span>
@endif
