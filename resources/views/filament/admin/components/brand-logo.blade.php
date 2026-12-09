@php
    $context = app(\App\Services\EntityContextService::class);
    $activeEntity = $context->activeEntity();
    $user = auth()->user();

    if (! $activeEntity && $user && $user->entity) {
        $activeEntity = $user->entity;
    }

    $title = $activeEntity ? ($activeEntity->name ?: $activeEntity->short_name) : 'Human Resource Information System';
    $logoUrl = $activeEntity?->logo_url;
    $logoHeight = 44;
@endphp

<div class="flex items-center gap-3" style="display: flex; align-items: center; gap: 0.75rem; height: 76px; min-height: 76px; background: transparent !important;">
    @if ($activeEntity && $logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="{{ $title }} Logo"
            class="shrink-0 object-contain"
            style="height: {{ $logoHeight }}px; max-height: {{ $logoHeight }}px; width: auto; max-width: 140px; object-fit: contain; object-position: left center; display: block; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.25));"
            loading="eager"
        />
        <span class="whitespace-nowrap text-[14px] font-bold tracking-tight text-zinc-900 dark:text-white">
            {{ $title }}
        </span>
    @else
        <span class="whitespace-nowrap text-[15px] font-bold tracking-tight text-zinc-900 dark:text-white">
            Human Resource Information System
        </span>
    @endif
</div>
