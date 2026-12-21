<?php

namespace App\Filament\Widgets;

use App\Enums\EntityCode;
use App\Filament\Widgets\Concerns\HasSkeletonPlaceholder;
use App\Models\DailyTimeRecord;
use App\Services\EntityContextService;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class AttendanceTrendChartWidget extends ChartWidget
{
    use HasSkeletonPlaceholder;

    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $placeholderHeight = '24rem';

    protected ?string $heading = 'Attendance & Tardiness Trend (Last 7 Days)';

    protected function skeletonView(): string
    {
        return 'filament.skeletons.chart';
    }

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return ['variant' => 'line'];
    }

    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $entity = app(EntityContextService::class)->activeEntity();
        $code = EntityCode::tryFrom((string) ($entity?->code ?? ''));
        $cacheKey = 'hris.widget.attendance_chart.'.($code?->value ?? 'all');

        $entityId = $entity?->id;

        /** @var array<string, mixed> */
        return Cache::remember($cacheKey, 120, function () use ($entityId): array {
            $startDate = Carbon::today()->subDays(6)->startOfDay();
            $endDate = Carbon::today()->endOfDay();

            $records = DailyTimeRecord::withoutGlobalScopes()
                ->when($entityId, fn ($q) => $q->where('entity_id', $entityId))
                ->whereBetween('record_date', [$startDate, $endDate])
                ->selectRaw('DATE(record_date) as day, status, count(*) as count')
                ->groupBy('day', 'status')
                ->get();

            $grouped = [];
            foreach ($records as $row) {
                $dayKey = (string) $row->day;
                $statusKey = $row->status instanceof \BackedEnum ? $row->status->value : (string) $row->status;
                $grouped[$dayKey][$statusKey] = (int) $row->count;
            }

            $days = [];
            $onTime = [];
            $late = [];
            $absent = [];

            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::today()->subDays($i);
                $dayKey = $date->format('Y-m-d');
                $days[] = $date->format('M d (D)');

                $onTime[] = $grouped[$dayKey]['present'] ?? 0;
                $late[] = ($grouped[$dayKey]['late'] ?? 0) + ($grouped[$dayKey]['late_and_undertime'] ?? 0);
                $absent[] = $grouped[$dayKey]['absent'] ?? 0;
            }

            return [
                'datasets' => [
                    [
                        'label' => 'Present on Time',
                        'data' => $onTime,
                        'borderColor' => '#10B981',
                        'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                        'fill' => true,
                    ],
                    [
                        'label' => 'Tardy / Late',
                        'data' => $late,
                        'borderColor' => '#F59E0B',
                        'backgroundColor' => 'rgba(245, 158, 11, 0.12)',
                        'fill' => true,
                    ],
                    [
                        'label' => 'Absences',
                        'data' => $absent,
                        'borderColor' => '#EF4444',
                        'backgroundColor' => 'rgba(239, 68, 68, 0.12)',
                        'fill' => true,
                    ],
                ],
                'labels' => $days,
            ];
        });
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}
