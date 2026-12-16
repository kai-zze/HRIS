<?php

namespace App\Filament\Resources\LeaveRequests;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\LeaveRequests\Pages\CreateLeaveRequest;
use App\Filament\Resources\LeaveRequests\Pages\EditLeaveRequest;
use App\Filament\Resources\LeaveRequests\Pages\ListLeaveRequests;
use App\Filament\Resources\LeaveRequests\Schemas\LeaveRequestForm;
use App\Filament\Resources\LeaveRequests\Tables\LeaveRequestsTable;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class LeaveRequestResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = LeaveRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->select([
                'id',
                'employee_id',
                'leave_type_id',
                'start_date',
                'end_date',
                'number_of_days',
                'status',
                'reason',
            ])
            ->with([
                'employee:id,first_name,middle_name,last_name,suffix,entity_id',
                'employee.entity:id,short_name',
                'leaveType:id,name',
            ]);

        $user = Auth::user();
        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            $query->whereHas('employee', fn ($q) => $q->where('entity_id', $user->entity_id ?? -1));
        } else {
            $activeEntityId = app(EntityContextService::class)->activeEntityId();
            if ($activeEntityId && $activeEntityId > 0) {
                $query->whereHas('employee', fn ($q) => $q->where('entity_id', $activeEntityId));
            }
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return LeaveRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeaveRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveRequests::route('/'),
            'create' => CreateLeaveRequest::route('/create'),
            'edit' => EditLeaveRequest::route('/{record}/edit'),
        ];
    }
}
