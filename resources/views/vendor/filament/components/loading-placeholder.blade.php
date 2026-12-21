@props([
    'loadingLabel' => null,
])

<div aria-hidden="true" {{ $attributes->class(['fi-loading-placeholder flex w-full flex-col gap-3 p-4']) }}>
    <div class="flex items-center justify-between gap-3">
        <div class="km-skel h-4 w-40 rounded-md"></div>
        <div class="km-skel h-4 w-16 rounded-full"></div>
    </div>
    <div class="km-skel h-3 w-full rounded-md"></div>
    <div class="km-skel h-3 w-4/5 rounded-md"></div>
    <span class="fi-sr-only">{{ $loadingLabel ?? __('filament::loading.label') }}</span>
</div>
