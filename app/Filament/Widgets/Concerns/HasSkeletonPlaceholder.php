<?php

namespace App\Filament\Widgets\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

trait HasSkeletonPlaceholder
{
    public function getLoadingPlaceholder(): View|Htmlable|null
    {
        return view($this->skeletonView(), $this->skeletonData());
    }

    protected function skeletonView(): string
    {
        return 'filament.skeletons.table';
    }

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return [];
    }
}
