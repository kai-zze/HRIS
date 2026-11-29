<?php

namespace App\Filament\Resources\DailyTimeRecords\Pages;

use App\Filament\Resources\DailyTimeRecords\DailyTimeRecordResource;
use Filament\Resources\Pages\Page;

class ListDailyTimeRecords extends Page
{
    protected static string $resource = DailyTimeRecordResource::class;

    protected string $view = 'filament.pages.attendance-coming-soon';

    protected static ?string $title = 'Daily Time Records (Coming Soon)';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'context' => 'admin',
        ];
    }
}
