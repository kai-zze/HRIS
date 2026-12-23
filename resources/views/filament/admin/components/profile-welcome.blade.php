@php
    $user = filament()->auth()->user();
    $userName = $user?->name ?? 'User';
    $roleName = $user?->getRoleNames()->first() ?? 'User';
    $initials = collect(preg_split('/\s+/', trim($userName)) ?: [])
        ->filter()
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->take(2)
        ->implode('');
    $initials = mb_strtoupper($initials !== '' ? $initials : 'U');
@endphp

<div class="rounded-xl border border-zinc-200 bg-white p-4 shadow-xs sm:p-5 dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex min-w-0 items-center gap-3 sm:gap-4">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-zinc-900 text-sm font-semibold text-white dark:bg-zinc-100 dark:text-zinc-900">
                {{ $initials }}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="text-base font-semibold text-zinc-900 dark:text-white">{{ $userName }}</p>
                    <span class="rounded-md bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                        {{ $roleName }}
                    </span>
                </div>
                <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $user?->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ filament()->getLogoutUrl() }}" class="w-full sm:w-auto">
            @csrf
            <button
                type="submit"
                class="km-touch-target km-focus-ring inline-flex w-full items-center justify-center gap-2 rounded-lg border border-zinc-300 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-50 sm:w-auto dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200 dark:hover:bg-zinc-700"
            >
                <x-heroicon-o-arrow-left-end-on-rectangle class="h-4 w-4" />
                <span>Sign out</span>
            </button>
        </form>
    </div>
</div>
