<?php

namespace App\Filament\Employee\Resources\MyDailyTimeRecords\Pages;

use App\Filament\Employee\Resources\MyDailyTimeRecords\MyDailyTimeRecordResource;
use Carbon\Carbon;
use chillerlan\QRCode\QRCode;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;

class ListMyDailyTimeRecords extends ListRecords
{
    protected static string $resource = MyDailyTimeRecordResource::class;

    protected static ?string $title = 'My DTR / Attendance';

    protected string $view = 'filament.employee.resources.my-daily-time-records.pages.list-my-daily-time-records';

    #[Url(as: 'date')]
    public string $selectedDate = '';

    public function mount(): void
    {
        parent::mount();

        $this->selectedDate = $this->selectedDate !== ''
            ? $this->resolvedSelectedDate()->toDateString()
            : Carbon::today()->toDateString();
    }

    public function goToToday(): void
    {
        $this->selectDate(Carbon::today());
    }

    public function goToYesterday(): void
    {
        $this->selectDate(Carbon::yesterday());
    }

    public function previousDay(): void
    {
        $this->selectDate($this->resolvedSelectedDate()->subDay());
    }

    public function nextDay(): void
    {
        $next = $this->resolvedSelectedDate()->addDay();

        if ($next->lte(Carbon::today())) {
            $this->selectDate($next);
        }
    }

    public function updatedSelectedDate(): void
    {
        $this->selectedDate = $this->resolvedSelectedDate()->toDateString();

        $this->flushCachedTableRecords();
        $this->resetPage();
    }

    public function getSelectedDateLabelProperty(): string
    {
        $date = $this->resolvedSelectedDate();

        return $date->isToday()
            ? 'Today — '.$date->format('M d, Y')
            : $date->format('l, M d, Y');
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        return $query->whereDate('record_date', $this->resolvedSelectedDate());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('myQrBadge')
                ->label('My Attendance QR ID')
                ->icon('heroicon-o-qr-code')
                ->color('primary')
                ->modalHeading('Employee Attendance QR ID Badge')
                ->modalDescription('Present this QR code at any KM100 terminal or optical QR scanner station.')
                ->modalWidth('md')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close')
                ->modalContent(function () {
                    $employee = auth()->user()?->employeeProfile();
                    if (! $employee) {
                        return view('filament.components.empty-qr');
                    }
                    $qrCode = (new QRCode)->render($employee->employee_number);

                    return view('filament.components.employee-attendance-qr', [
                        'employee' => $employee,
                        'qrCode' => $qrCode,
                    ]);
                }),
        ];
    }

    private function selectDate(Carbon $date): void
    {
        $this->selectedDate = $date->toDateString();

        $this->flushCachedTableRecords();
        $this->resetPage();
    }

    private function resolvedSelectedDate(): Carbon
    {
        try {
            return $this->selectedDate !== ''
                ? Carbon::parse($this->selectedDate)->startOfDay()
                : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }
}
