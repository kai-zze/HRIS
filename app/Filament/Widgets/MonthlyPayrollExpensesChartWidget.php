<?php

namespace App\Filament\Widgets;

use App\Models\PayrollRun;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Cache;

class MonthlyPayrollExpensesChartWidget extends ChartWidget
{
    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Monthly Payroll & Labor Cost Summary';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        /** @var array<string, mixed> */
        return Cache::remember('hris.widget.payroll_chart', 120, function (): array {
            $runs = PayrollRun::withoutGlobalScopes()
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

            if (empty($labels)) {
                $labels = ['Jan 1-15', 'Jan 16-31', 'Feb 1-15'];
                $grossData = [250000, 255000, 260000];
                $netData = [218000, 222000, 226000];
            }

            return [
                'datasets' => [
                    [
                        'label' => 'Total Gross Earnings (₱)',
                        'data' => $grossData,
                        'backgroundColor' => '#3B3B3D',
                    ],
                    [
                        'label' => 'Total Net Disbursed (₱)',
                        'data' => $netData,
                        'backgroundColor' => '#F2851D',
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
}
