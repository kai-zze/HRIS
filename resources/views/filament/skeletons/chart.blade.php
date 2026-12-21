@props([
    'variant' => 'bar',
])

@php
    $barHeights = ['h-[38%]', 'h-[64%]', 'h-[52%]', 'h-[82%]', 'h-[46%]', 'h-[74%]', 'h-[60%]'];
@endphp

<div class="flex h-full w-full flex-col justify-between gap-4 p-5">
    {{-- Header --}}
    <div class="flex items-center justify-between gap-4">
        <div class="space-y-2">
            <div class="km-skel h-4 w-52 rounded-md"></div>
            <div class="km-skel h-3 w-36 rounded-md"></div>
        </div>
        <div class="km-skel h-7 w-24 rounded-lg"></div>
    </div>

    {{-- Chart Body --}}
    @if ($variant === 'doughnut')
        <div class="flex flex-1 flex-col items-center justify-center gap-5 sm:flex-row">
            <div class="relative flex h-40 w-40 shrink-0 items-center justify-center">
                <div class="km-skel h-40 w-40 rounded-full"></div>
                <div class="absolute h-20 w-20 rounded-full bg-white dark:bg-gray-900"></div>
            </div>
            <div class="w-full max-w-[11rem] space-y-2.5">
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <div class="km-skel h-2.5 w-2.5 rounded-full"></div>
                            <div class="km-skel h-3 w-20 rounded"></div>
                        </div>
                        <div class="km-skel h-3 w-8 rounded"></div>
                    </div>
                @endfor
            </div>
        </div>
    @elseif ($variant === 'line')
        <div class="relative flex flex-1 flex-col justify-end gap-2 pt-3">
            <div class="flex flex-1 flex-col justify-between">
                @for ($i = 0; $i < 4; $i++)
                    <div class="h-px w-full bg-slate-200/70 dark:bg-white/10"></div>
                @endfor
            </div>
            <div class="km-skel h-24 w-full rounded-lg opacity-80"></div>
            <div class="flex justify-between pt-1">
                @for ($i = 0; $i < 7; $i++)
                    <div class="km-skel h-2.5 w-8 rounded"></div>
                @endfor
            </div>
        </div>
    @else
        <div class="flex flex-1 items-end justify-between gap-3 pt-4">
            @foreach ($barHeights as $heightClass)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                    <div class="km-skel w-full max-w-[2.5rem] {{ $heightClass }} rounded-t-md"></div>
                    <div class="km-skel h-2.5 w-8 rounded"></div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Legend --}}
    <div class="flex items-center justify-center gap-4 pt-1">
        <div class="km-skel h-3 w-20 rounded-full"></div>
        <div class="km-skel h-3 w-20 rounded-full"></div>
        <div class="km-skel h-3 w-16 rounded-full"></div>
    </div>
</div>
