<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Filament\Widgets\AttendanceTrendChartWidget;
use App\Filament\Widgets\HeadcountDistributionChartWidget;
use App\Filament\Widgets\MonthlyPayrollExpensesChartWidget;
use App\Filament\Widgets\TopPerformersLeaderboardWidget;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WidgetSkeletonLoaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_lazy_dashboard_widgets_render_custom_skeleton_placeholders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $owner = User::query()
            ->role(RoleName::Owner->value)
            ->firstOrFail();

        $this->actingAs($owner);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $widgets = [
            AttendanceTrendChartWidget::class,
            HeadcountDistributionChartWidget::class,
            MonthlyPayrollExpensesChartWidget::class,
            TopPerformersLeaderboardWidget::class,
        ];

        foreach ($widgets as $widgetClass) {
            $widget = app($widgetClass);
            $placeholderHtml = $widget->getLoadingPlaceholder()?->render() ?? '';

            $this->assertFalse($widgetClass::isLazyLoaded(), "{$widgetClass} should load eagerly.");
            $this->assertStringContainsString('km-skel', $placeholderHtml, "{$widgetClass} should render km-skel shimmer skeleton.");
        }
    }
}
