<?php

namespace App\Filament\Widgets;

use App\Models\LeaveRequest;
use App\Services\EntityContextService;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class LeaveCalendarWidget extends TableWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $cacheKey = 'hris.widget.leave_calendar.'.($activeEntityId ?? 'all');

        /** @var array<int, array{employee: array, leaveType: array, start_date: string, end_date: string, number_of_days: int, reason: string}> $cachedData */
        $cachedData = Cache::remember($cacheKey, 120, function () use ($activeEntityId): array {
            $query = LeaveRequest::query()
                ->with(['employee.entity', 'employee.department', 'leaveType'])
                ->where('status', 'approved')
                ->where('end_date', '>=', now()->toDateString())
                ->where('start_date', '<=', now()->addDays(30)->toDateString())
                ->orderBy('start_date', 'asc');

            if ($activeEntityId !== null && $activeEntityId > 0) {
                $query->whereHas('employee', fn ($q) => $q->where('entity_id', $activeEntityId));
            }

            return $query->limit(5)->get()->toArray();
        });

        return $table
            ->heading('Active & Upcoming Employee Leaves (Next 30 Days)')
            ->description('Live visibility into planned employee leaves to optimize daily team coverage across operations.')
            ->query(fn (): Builder => LeaveRequest::query()->whereKey(array_column($cachedData, 'id'))->with(['employee.entity', 'employee.department', 'leaveType'])->orderBy('start_date', 'asc'))
            ->columns([
                TextColumn::make('employee.full_name')->label('Employee')->weight('bold'),
                TextColumn::make('employee.entity.short_name')->label('Entity'),
                TextColumn::make('employee.department.name')->label('Department')->placeholder('—'),
                TextColumn::make('leaveType.name')->label('Leave Type'),
                TextColumn::make('start_date')->label('Start Date')->date('M d, Y (D)'),
                TextColumn::make('end_date')->label('End Date')->date('M d, Y (D)'),
                TextColumn::make('number_of_days')->label('Duration')->formatStateUsing(fn ($state) => "{$state}d")->weight('bold'),
                TextColumn::make('reason')->label('Reason / Notes')->limit(40),
            ])
            ->emptyStateHeading('No upcoming leaves scheduled')
            ->emptyStateDescription('All employees are scheduled on-duty for the next 30 days.')
            ->paginated(false);
    }
}
