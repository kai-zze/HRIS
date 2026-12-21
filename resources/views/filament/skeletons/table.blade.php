@props([
    'rows' => 5,
    'showRank' => false,
])

@php
    $widths = ['w-3/4', 'w-2/3', 'w-4/5', 'w-1/2', 'w-5/6'];
@endphp

<div class="flex h-full w-full flex-col justify-between gap-4 p-5">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-4">
        <div class="space-y-2">
            <div class="km-skel h-4 w-48 rounded-md"></div>
            <div class="km-skel h-3 w-64 rounded-md"></div>
        </div>
        <div class="km-skel h-7 w-24 rounded-full"></div>
    </div>

    {{-- Table Header --}}
    <div class="grid grid-cols-12 items-center gap-3 border-y border-slate-200/80 py-2.5 dark:border-white/10">
        <div class="col-span-2">
            <div class="km-skel h-2.5 w-12 rounded"></div>
        </div>
        <div class="col-span-4">
            <div class="km-skel h-2.5 w-20 rounded"></div>
        </div>
        <div class="col-span-3">
            <div class="km-skel h-2.5 w-16 rounded"></div>
        </div>
        <div class="col-span-3 flex justify-end">
            <div class="km-skel h-2.5 w-14 rounded"></div>
        </div>
    </div>

    {{-- Table Rows --}}
    <div class="flex-1 space-y-3 overflow-hidden">
        @for ($i = 0; $i < $rows; $i++)
            <div class="grid grid-cols-12 items-center gap-3 py-1">
                <div class="col-span-2 flex items-center gap-2">
                    @if ($showRank)
                        <div class="km-skel h-6 w-16 rounded-full"></div>
                    @else
                        <div class="km-skel h-3 w-14 rounded"></div>
                    @endif
                </div>
                <div class="col-span-4 flex items-center gap-2.5">
                    <div class="km-skel h-8 w-8 shrink-0 rounded-full"></div>
                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="km-skel h-3 {{ $widths[$i % count($widths)] }} rounded"></div>
                        <div class="km-skel h-2.5 w-1/2 rounded"></div>
                    </div>
                </div>
                <div class="col-span-3">
                    <div class="km-skel h-5 w-20 rounded-full"></div>
                </div>
                <div class="col-span-3 flex justify-end">
                    <div class="km-skel h-3.5 w-12 rounded"></div>
                </div>
            </div>
        @endfor
    </div>
</div>
