<x-filament-panels::page>
    <div class="space-y-6">
        @if ($this->announcements->isEmpty())
            <div class="rounded-xl border border-zinc-200 bg-white p-8 text-center shadow-sm sm:p-12 dark:border-zinc-800 dark:bg-zinc-900">
                <x-heroicon-o-megaphone class="mx-auto h-12 w-12 text-zinc-400 mb-3" />
                <h3 class="font-semibold text-lg text-zinc-800 dark:text-zinc-200">No Announcements at this Time</h3>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                    All upcoming group-wide and entity advisories will be published here.
                </p>
            </div>
        @else
            @php
                $sanitizer = new \Symfony\Component\HtmlSanitizer\HtmlSanitizer(
                    (new \Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig())->allowSafeElements()
                );
            @endphp
            <div class="grid grid-cols-1 gap-4 sm:gap-6">
                @foreach ($this->announcements as $item)
                    <div class="relative overflow-hidden rounded-xl border {{ $item->is_pinned ? 'border-zinc-400 bg-zinc-50/20 dark:border-zinc-600 dark:bg-zinc-900/40' : 'border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-900' }} p-4 shadow-sm sm:p-6">
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            @if ($item->is_pinned)
                                <span class="inline-flex items-center rounded-md bg-zinc-800 px-2.5 py-0.5 text-[11px] font-semibold text-white uppercase tracking-wider shadow-sm dark:bg-zinc-200 dark:text-zinc-900">
                                    Pinned Advisory
                                </span>
                            @endif
                            <span class="inline-flex items-center rounded-md bg-zinc-100 px-2.5 py-0.5 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                {{ $item->category }}
                            </span>
                            @if ($item->entity)
                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400">
                                    {{ $item->entity->name }}
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-md bg-zinc-100 px-2.5 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                                    All Companies
                                </span>
                            @endif
                            <span class="text-xs text-zinc-600 dark:text-zinc-400">
                                &bull; Published on {{ $item->published_at?->format('F d, Y \a\t h:i A') }}
                            </span>
                        </div>

                        <h3 class="text-base font-bold text-zinc-900 sm:text-lg dark:text-white mt-1">
                            {{ $item->title }}
                        </h3>

                        <div class="prose prose-zinc dark:prose-invert max-w-none mt-3 break-words text-sm text-zinc-700 dark:text-zinc-300 leading-relaxed">
                            {!! $sanitizer->sanitize((string) $item->content) !!}
                        </div>

                        @if ($item->author)
                            <div class="mt-4 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500">
                                <span>Announced by <strong>{{ $item->author->name }}</strong></span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
