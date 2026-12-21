<?php

namespace App\Filament\Widgets;

use App\Enums\EntityCode;
use App\Enums\RoleName;
use App\Filament\Widgets\Concerns\HasSkeletonPlaceholder;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\EntityContextService;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class MonthlyPayrollExpensesChartWidget extends ChartWidget
{
    use HasSkeletonPlaceholder;

    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $placeholderHeight = '22rem';

    protected ?string $heading = 'Monthly Payroll & Labor Cost Summary';

    protected function skeletonView(): string
    {
        return 'filament.skeletons.chart';
    }

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return ['variant' => 'bar'];
    }

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->hasAnyRole([
            RoleName::Owner->value,
            RoleName::HrAdmin->value,
        ]);
    }

    protected function getData(): array
    {
        $entity = app(EntityContextService::class)->activeEntity();
        $code = EntityCode::tryFrom((string) ($entity?->code ?? ''));
        $cacheKey = 'hris.widget.payroll_chart.'.($code?->value ?? 'all');

        $entityId = $entity?->id;

        /** @var array<string, mixed> */
        return Cache::remember($cacheKey, 120, function () use ($entityId): array {
            $runs = PayrollRun::withoutGlobalScopes()
                ->when($entityId, fn ($q) => $q->where('entity_id', $entityId))
                ->whereIn('status', ['approved', 'locked'])
                ->orderBy('cutoff_start', 'asc')
                ->limit(6)
                ->get(['cutoff_start', 'total_gross', 'total_net']);

            $labels = [];
            $grossData = [];
            $netData = [];

            foreach ($runs as $run) {
                $labels[] = $run->cutoff_start->format('M d').' Cutoff';
                $grossData[] = (float) $run->total_gross;
                $netData[] = (float) $run->total_net;
            }

            return [
                'datasets' => [
                    [
                        'label' => 'Total Gross Earnings (₱)',
                        'data' => $grossData,
                        'backgroundColor' => '#2563EB',
                    ],
                    [
                        'label' => 'Total Net Disbursed (₱)',
                        'data' => $netData,
                        'backgroundColor' => '#10B981',
                    ],
                ],
                'labels' => $labels,
            ];
        });
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        callback: (value) => '₱' + Number(value).toLocaleString(),
                    },
                },
            },
        }
        JS);
    }
}
