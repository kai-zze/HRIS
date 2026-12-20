<?php

namespace App\Filament\Resources\EmployeeLoans;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\EmployeeLoans\Pages\CreateEmployeeLoan;
use App\Filament\Resources\EmployeeLoans\Pages\EditEmployeeLoan;
use App\Filament\Resources\EmployeeLoans\Pages\ListEmployeeLoans;
use App\Filament\Resources\EmployeeLoans\Schemas\EmployeeLoanForm;
use App\Filament\Resources\EmployeeLoans\Tables\EmployeeLoansTable;
use App\Models\EmployeeLoan;
use App\Models\User;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class EmployeeLoanResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = EmployeeLoan::class;

    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|UnitEnum|null $navigationGroup = 'Payroll & Compensation';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return EmployeeLoanForm::configure($schema);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('employee');

        $user = Auth::user();

        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            $query->whereHas('employee', fn ($q) => $q->where('entity_id', $user->entity_id ?? -1));

            return $query;
        }

        $activeEntityId = app(EntityContextService::class)->activeEntityId();

        if ($activeEntityId && $activeEntityId > 0) {
            $query->whereHas('employee', fn ($q) => $q->where('entity_id', $activeEntityId));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return EmployeeLoansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmployeeLoans::route('/'),
            'create' => CreateEmployeeLoan::route('/create'),
            'edit' => EditEmployeeLoan::route('/{record}/edit'),
        ];
    }
}
