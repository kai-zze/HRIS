@php
    $context = app(\App\Services\EntityContextService::class);
    $activeEntity = $context->activeEntity();
    $user = auth()->user();

    if (!$activeEntity && $user && $user->entity) {
        $activeEntity = $user->entity;
    }

    $title = $activeEntity ? ($activeEntity->short_name ?: $activeEntity->name) : 'KM100 Group';
    $logoUrl = $activeEntity ? $activeEntity->logo_url : asset('images/km100-logo.jpg');
@endphp

<div class="flex items-center py-1" style="display: flex; align-items: center; width: 100%;">
    <div
        class="flex shrink-0 items-center justify-start overflow-hidden"
        style="height: 64px; width: 220px; max-width: 100%; flex-shrink: 0; display: flex; align-items: center; justify-content: flex-start; overflow: hidden; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important;"
    >
        <img
            src="{{ $logoUrl }}"
            alt="{{ $title }} Logo"
            class="object-contain"
            style="height: 64px; width: 100%; max-width: 220px; max-height: 64px; object-fit: contain; object-position: left center; display: block; border: none !important; outline: none !important; box-shadow: none !important;"
            loading="eager"
        />
    </div>
</div>
