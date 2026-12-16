@php
    $context = app(\App\Services\EntityContextService::class);
    $activeEntity = $context->activeEntity();
    $user = auth()->user();

    if (! $activeEntity && $user && $user->entity) {
        $activeEntity = $user->entity;
    }

    $title = $activeEntity ? ($activeEntity->name ?: $activeEntity->short_name) : 'Human Resource Information System';
    $logoUrl = $activeEntity?->logo_url;
    $isWideLogo = $activeEntity && in_array($activeEntity->code, ['KNOAH', 'REDGOOSE'], true);
    $logoHeight = $isWideLogo ? 40 : 38;
@endphp

<div class="flex min-w-0 max-w-full items-center gap-2.5 overflow-hidden" style="display: flex; align-items: center; gap: 0.625rem; height: 56px; min-height: 56px; background: transparent !important;">
    @if ($activeEntity && $logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="{{ $title }} Logo"
            title="{{ $title }}"
            class="shrink-0 object-contain"
            style="height: {{ $logoHeight }}px; max-height: {{ $logoHeight }}px; width: auto; max-width: {{ $isWideLogo ? '140px' : '40px' }}; object-fit: contain; object-position: left center; display: block; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important;"
            loading="eager"
        />
        @unless ($isWideLogo)
            <div class="min-w-0 flex flex-col" style="line-height: 1.2;">
                <span class="truncate text-[13.5px] font-bold" style="color: var(--km-ink);">
                    {{ $activeEntity->short_name ?: $title }}
                </span>
                @if ($activeEntity->name && $activeEntity->name !== $activeEntity->short_name)
                    <span class="hidden sm:block truncate text-[11px] font-medium" style="color: var(--km-ink-muted);">
                        {{ $activeEntity->name }}
                    </span>
                @endif
            </div>
        @endunless
    @else
        <img
            src="{{ asset('favicon.svg') }}"
            alt="KM100 Group"
            style="width: 30px; height: 30px; border-radius: 7px; display: block; flex: 0 0 auto;"
            loading="eager"
        />
        <div class="min-w-0 flex flex-col" style="line-height: 1.2;">
            <span class="truncate text-[13.5px] font-bold" style="color: var(--km-ink);">
                KM100 Group
            </span>
            <span class="hidden sm:block truncate text-[11px] font-medium" style="color: var(--km-ink-muted);">
                Human Resource Information System
            </span>
        </div>
    @endif
</div>
