@php
    $formats = [
        'xlsx' => ['label' => 'Excel', 'icon' => 'heroicon-o-table-cells', 'primary' => true],
        'pdf' => ['label' => 'PDF', 'icon' => 'heroicon-o-document-text', 'primary' => false],
        'csv' => ['label' => 'CSV', 'icon' => 'heroicon-o-arrow-down-tray', 'primary' => false],
    ];
@endphp

<div class="grid grid-cols-1 min-[400px]:grid-cols-3 gap-2">
    @foreach ($formats as $format => $meta)
        @php
            $target = "{$method}('{$format}')";
            $classes = $meta['primary']
                ? 'km-brand-btn km-touch-target km-focus-ring inline-flex items-center justify-center gap-1.5 rounded-lg hover:opacity-90 active:scale-[0.98] disabled:opacity-60 disabled:cursor-wait text-white px-3 py-2 text-xs font-semibold transition shadow-sm'
                : 'km-touch-target km-focus-ring inline-flex items-center justify-center gap-1.5 rounded-lg border border-zinc-300 bg-white hover:bg-zinc-50 active:scale-[0.98] disabled:opacity-60 disabled:cursor-wait text-zinc-800 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700 px-3 py-2 text-xs font-semibold transition';
        @endphp
        <button
            type="button"
            x-data="{ exporting: false }"
            x-on:click="if (exporting) return; exporting = true; $wire.{{ $target }}.finally(() => { exporting = false; })"
            x-bind:disabled="exporting"
            x-bind:aria-busy="exporting"
            class="{{ $classes }}"
        >
            <span x-show="! exporting" class="inline-flex items-center gap-1.5">
                <x-dynamic-component :component="$meta['icon']" class="h-4 w-4" />
                <span>{{ $meta['label'] }}</span>
            </span>
            <span x-show="exporting" x-cloak class="inline-flex items-center gap-1.5">
                <x-filament::loading-indicator class="h-4 w-4" />
                <span>Exporting...</span>
            </span>
        </button>
    @endforeach
</div>
