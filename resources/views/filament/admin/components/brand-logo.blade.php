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

<div class="flex items-center gap-2.5" style="display: flex; align-items: center; gap: 0.625rem; height: 64px; min-height: 64px; background: transparent !important;">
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
            <div style="display: flex; flex-direction: column; min-width: 0; line-height: 1.2;">
                <span style="font-size: 13.5px; font-weight: 700; color: var(--km-ink); white-space: nowrap;">
                    {{ $activeEntity->short_name ?: $title }}
                </span>
                @if ($activeEntity->name && $activeEntity->name !== $activeEntity->short_name)
                    <span style="font-size: 11px; font-weight: 500; color: var(--km-ink-muted); white-space: nowrap;">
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
        <div style="display: flex; flex-direction: column; min-width: 0; line-height: 1.2;">
            <span style="font-size: 13.5px; font-weight: 700; color: var(--km-ink); white-space: nowrap;">
                KM100 Group
            </span>
            <span style="font-size: 11px; font-weight: 500; color: var(--km-ink-muted); white-space: nowrap;">
                Human Resource Information System
            </span>
        </div>
    @endif
</div>
