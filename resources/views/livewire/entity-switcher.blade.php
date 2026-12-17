<div class="flex items-center">
    @if ($canSwitch)
        <div class="flex items-center">
            <label for="km100-entity-switcher" class="sr-only">Active entity scope</label>

            <select
                id="km100-entity-switcher"
                wire:model.live="entityId"
                aria-label="Switch active entity scope"
                title="Switch operating business scope"
                class="km-focus-ring max-w-[6.75rem] min-[390px]:max-w-[8.5rem] sm:max-w-[12rem] lg:max-w-[14rem] truncate cursor-pointer rounded-md border border-zinc-200 bg-white py-1.5 pe-6 ps-2 text-xs font-semibold text-zinc-800 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200"
            >
                <option value="" class="bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
                    All Operating Businesses
                </option>
                @foreach ($entities as $entity)
                    <option value="{{ $entity->id }}" class="bg-white text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100">
                        {{ $entity->short_name }}
                    </option>
                @endforeach
            </select>
        </div>
    @elseif ($lockedEntity)
        <div
            class="km-touch-target flex max-w-[6.75rem] min-[390px]:max-w-[8.5rem] sm:max-w-[12rem] lg:max-w-[14rem] items-center rounded-md border border-zinc-200 bg-white px-2.5 py-1.5 shadow-2xs dark:border-zinc-700 dark:bg-zinc-800"
            title="Your access is limited to {{ $lockedEntity->short_name }}"
        >
            <span class="truncate text-xs font-semibold text-zinc-800 dark:text-zinc-200">
                {{ $lockedEntity->short_name }}
            </span>
        </div>
    @endif
</div>
