<div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-4">
    @for ($i = 0; $i < 4; $i++)
        <div class="space-y-3 rounded-xl border border-slate-200/80 p-4 dark:border-white/10">
            <div class="flex items-center justify-between">
                <div class="km-skel h-3 w-24 rounded"></div>
                <div class="km-skel h-6 w-6 rounded-md"></div>
            </div>
            <div class="km-skel h-7 w-16 rounded-md"></div>
            <div class="km-skel h-2.5 w-32 rounded"></div>
        </div>
    @endfor
</div>
