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

<div class="flex items-center" style="display: flex; align-items: center; min-width: 240px; width: 240px; height: 64px;">
    <img
        src="{{ $logoUrl }}"
        alt="{{ $title }} Logo"
        class="object-contain"
        style="height: 64px; width: 240px; min-width: 240px; max-height: 64px; object-fit: contain; object-position: left center; display: block; border: none !important; outline: none !important; box-shadow: none !important; background: transparent !important;"
        loading="eager"
    />
</div>
