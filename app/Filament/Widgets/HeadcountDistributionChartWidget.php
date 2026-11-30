<?php

namespace App\Filament\Widgets;

use App\Models\Employee;
use App\Models\Entity;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class HeadcountDistributionChartWidget extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Group Headcount by Operating Entity';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        /** @var array<string, mixed> */
        return Cache::remember('hris.widget.headcount_chart', 120, function (): array {
            $counts = Employee::withoutGlobalScopes()
                ->whereNotIn('employment_status', ['resigned', 'terminated'])
                ->selectRaw('entity_id, count(*) as count')
                ->groupBy('entity_id')
                ->pluck('count', 'entity_id')
                ->all();

            $entities = Entity::all(['id', 'short_name', 'code']);
            $labels = [];
            $data = [];

            foreach ($entities as $entity) {
                $labels[] = $entity->short_name ?: $entity->code;
                $data[] = (int) ($counts[$entity->id] ?? 0);
            }

            return [
                'datasets' => [
                    [
                        'label' => 'Active Employees',
                        'data' => $data,
                        'backgroundColor' => [
                            '#18181B', // Zinc 900
                            '#3F3F46', // Zinc 700
                            '#71717A', // Zinc 500
                            '#A1A1AA', // Zinc 400
                            '#D4D4D8', // Zinc 300
                        ],
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
