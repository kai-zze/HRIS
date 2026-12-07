@php
    $context = app(\App\Services\EntityContextService::class);
    $activeEntity = $context->activeEntity();
    $user = auth()->user();

    if (! $activeEntity && $user && $user->entity) {
        $activeEntity = $user->entity;
    }

    $title = $activeEntity ? ($activeEntity->short_name ?: $activeEntity->name) : 'Group HRIS';
    $logoUrl = $activeEntity?->logo_url;
    $logoHeight = 48;
@endphp

<div class="flex items-center" style="display: flex; align-items: center; height: 76px; min-height: 76px; max-width: 380px; background: transparent !important;">
    @if ($activeEntity && $logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="{{ $title }} Logo"
            class="object-contain"
            style="height: {{ $logoHeight }}px; max-height: {{ $logoHeight }}px; width: auto; max-width: 360px; object-fit: contain; object-position: left center; display: block; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important; filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.25));"
            loading="eager"
        />
    @else
        <span class="whitespace-nowrap text-[15px] font-bold tracking-tight text-zinc-900 dark:text-white">
            Human Resource Information System
        </span>
    @endif
</div>
