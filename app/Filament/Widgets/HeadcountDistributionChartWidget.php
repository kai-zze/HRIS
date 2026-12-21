<?php

namespace App\Filament\Widgets;

use App\Enums\EntityCode;
use App\Filament\Widgets\Concerns\HasSkeletonPlaceholder;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Services\EntityContextService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class HeadcountDistributionChartWidget extends ChartWidget
{
    use HasSkeletonPlaceholder;

    private const DEPARTMENT_PALETTE = [
        '#2563EB',
        '#0D9488',
        '#D97706',
        '#7C3AED',
        '#DC2626',
        '#0284C7',
        '#65A30D',
        '#DB2777',
        '#4F46E5',
        '#0F766E',
        '#B45309',
        '#475569',
    ];

    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $placeholderHeight = '22rem';

    protected ?string $heading = 'Group Headcount by Operating Entity';

    protected function skeletonView(): string
    {
        return 'filament.skeletons.chart';
    }

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return ['variant' => 'doughnut'];
    }

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    protected string $view = 'filament.widgets.headcount-distribution-chart';

    public function getHeading(): string
    {
        $entity = app(EntityContextService::class)->activeEntity();

        if ($entity !== null) {
            return $this->entityDisplayName($entity).' Headcount by Department';
        }

        return $this->isSingleEntityScope()
            ? 'Operating Entity Headcount by Department'
            : 'Group Headcount by Operating Entity';
    }

    public function getDescription(): ?string
    {
        $data = $this->getCachedData();
        $values = $data['datasets'][0]['data'] ?? [];
        $total = array_sum(array_map('intval', $values));
        $categories = count($data['labels'] ?? []);

        if ($total < 1) {
            return null;
        }

        $unit = $this->isSingleEntityScope()
            ? ($categories === 1 ? 'department' : 'departments')
            : ($categories === 1 ? 'operating entity' : 'operating entities');

        return number_format($total)." active employees across {$categories} {$unit}";
    }

    public function getEmptyStateHeading(): string
    {
        return $this->isSingleEntityScope()
            ? 'No department headcount to display'
            : 'No group headcount to display';
    }

    public function getEmptyStateDescription(): ?string
    {
        $entity = app(EntityContextService::class)->activeEntity();

        if ($entity !== null) {
            return 'There are no active employees assigned to '.$this->entityDisplayName($entity).' yet.';
        }

        return $this->isSingleEntityScope()
            ? 'There are no active employees in this operating entity yet.'
            : 'There are no active employees across the operating entities yet.';
    }

    /**
     * @return array<int, array{label: string, value: int, percentage: string, color: string}>
     */
    public function getLegendItems(): array
    {
        $data = $this->getCachedData();
        $labels = $data['labels'] ?? [];
        $dataset = $data['datasets'][0] ?? [];
        $values = $dataset['data'] ?? [];
        $total = array_sum(array_map('intval', $values));
        $colors = $dataset['backgroundColor'] ?? [];
        $colors = is_array($colors) ? array_values($colors) : [$colors];

        $items = [];

        foreach ($labels as $index => $label) {
            $value = (int) ($values[$index] ?? 0);
            $percentage = $total > 0 ? ($value / $total) * 100 : 0;

            $items[] = [
                'label' => (string) $label,
                'value' => $value,
                'percentage' => number_format($percentage, 1),
                'color' => (string) ($colors[$index % max(1, count($colors))] ?? '#52525B'),
            ];
        }

        return $items;
    }

    protected function getData(): array
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $isSingleEntity = $activeEntityId !== null && $activeEntityId > 0;
        $cacheKey = 'hris.widget.headcount_chart.v2.'.($isSingleEntity ? 'entity_'.$activeEntityId : 'all');

        /** @var array<string, mixed> */
        return Cache::remember($cacheKey, 120, function () use ($activeEntityId, $isSingleEntity): array {
            return $isSingleEntity
                ? $this->departmentBreakdown((int) $activeEntityId)
                : $this->entityBreakdown();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function entityBreakdown(): array
    {
        $counts = Employee::query()
            ->whereNotIn('employment_status', ['resigned', 'terminated'])
            ->selectRaw('entity_id, count(*) as count')
            ->groupBy('entity_id')
            ->pluck('count', 'entity_id')
            ->all();

        if ($counts === []) {
            return [];
        }

        $entities = Entity::query()
            ->whereIn('id', array_keys($counts))
            ->orderBy('id')
            ->get(['id', 'short_name', 'code', 'name']);

        $labels = [];
        $values = [];
        $colors = [];

        foreach ($entities as $entity) {
            $count = (int) ($counts[$entity->id] ?? 0);

            if ($count < 1) {
                continue;
            }

            $labels[] = $this->entityDisplayName($entity);
            $values[] = $count;
            $colors[] = EntityCode::tryFrom((string) $entity->code)?->brandHex() ?? '#52525B';
        }

        return $this->chartData($labels, $values, $colors);
    }

    /**
     * @return array<string, mixed>
     */
    private function departmentBreakdown(int $entityId): array
    {
        $counts = Employee::query()
            ->where('entity_id', $entityId)
            ->whereNotIn('employment_status', ['resigned', 'terminated'])
            ->selectRaw('department_id, count(*) as count')
            ->groupBy('department_id')
            ->pluck('count', 'department_id')
            ->all();

        if ($counts === []) {
            return [];
        }

        $assignedCounts = [];
        $unassignedCount = 0;

        foreach ($counts as $departmentId => $count) {
            $count = (int) $count;

            if ($count < 1) {
                continue;
            }

            $departmentId = (int) $departmentId;

            if ($departmentId > 0) {
                $assignedCounts[$departmentId] = ($assignedCounts[$departmentId] ?? 0) + $count;
            } else {
                $unassignedCount += $count;
            }
        }

        $departments = $assignedCounts === []
            ? []
            : Department::withoutEntityScope()
                ->withTrashed()
                ->whereIn('id', array_keys($assignedCounts))
                ->pluck('name', 'id')
                ->all();

        $rows = [];

        foreach ($assignedCounts as $departmentId => $count) {
            $name = $departments[$departmentId] ?? null;

            if (blank($name)) {
                $unassignedCount += $count;

                continue;
            }

            $rows[] = [
                'label' => (string) $name,
                'count' => $count,
            ];
        }

        if ($unassignedCount > 0) {
            $rows[] = [
                'label' => 'Unassigned',
                'count' => $unassignedCount,
            ];
        }

        usort($rows, fn (array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcasecmp($a['label'], $b['label']));

        $labels = array_column($rows, 'label');
        $values = array_column($rows, 'count');
        $colors = $this->departmentColors($entityId, count($rows));

        return $this->chartData($labels, $values, $colors);
    }

    /**
     * @param  array<int, string>  $labels
     * @param  array<int, int>  $values
     * @param  array<int, string>  $colors
     * @return array<string, mixed>
     */
    private function chartData(array $labels, array $values, array $colors): array
    {
        if ($labels === []) {
            return [];
        }

        return [
            'datasets' => [
                [
                    'label' => 'Active Employees',
                    'data' => $values,
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function departmentColors(int $entityId, int $count): array
    {
        $code = EntityCode::tryFrom((string) (Entity::query()->whereKey($entityId)->value('code') ?? ''));
        $palette = array_values(array_unique(array_merge(
            $code?->chartPalette() ?? [],
            self::DEPARTMENT_PALETTE,
        )));

        $colors = [];

        for ($index = 0; $index < $count; $index++) {
            $colors[] = $palette[$index % count($palette)];
        }

        return $colors;
    }

    private function isSingleEntityScope(): bool
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();

        return $activeEntityId !== null && $activeEntityId > 0;
    }

    private function entityDisplayName(Entity $entity): string
    {
        foreach ([$entity->short_name, $entity->code, $entity->name] as $candidate) {
            if (filled($candidate)) {
                return (string) $candidate;
            }
        }

        return 'Operating Entity';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            cutout: '62%',
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    callbacks: {
                        label(context) {
                            const values = context.dataset?.data ?? [];
                            const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
                            const value = Number(context.raw ?? context.parsed ?? 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';

                            return `${context.label}: ${value.toLocaleString()} (${percentage}%)`;
                        },
                    },
                },
            },
        }
        JS);
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
