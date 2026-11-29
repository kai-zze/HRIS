<?php

namespace App\Filament\Employee\Widgets;

use App\Models\Employee;
use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;

class EmployeeWelcomeWidget extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.employee.widgets.employee-welcome-widget';

    #[Computed]
    public function employee(): ?Employee
    {
        return auth()->user()?->employeeProfile();
    }
}
