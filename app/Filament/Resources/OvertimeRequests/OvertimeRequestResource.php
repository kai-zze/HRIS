<?php

namespace App\Filament\Resources\OvertimeRequests;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\OvertimeRequests\Pages\ListOvertimeRequests;
use App\Filament\Resources\OvertimeRequests\Tables\OvertimeRequestsTable;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OvertimeRequestResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = OvertimeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?int $navigationSort = 3;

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
                'overtime_date',
                'start_time',
                'end_time',
                'hours_requested',
                'purpose',
                'status',
            ])
            ->with([
                'employee:id,first_name,middle_name,last_name,suffix,entity_id,user_id',
                'employee.entity:id,short_name',
            ]);

        $user = Auth::user();
        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            $query->whereHas('employee', fn (Builder $q): Builder => $q->where('entity_id', $user->entity_id ?? -1));
        } else {
            $activeEntityId = app(EntityContextService::class)->activeEntityId();
            if ($activeEntityId && $activeEntityId > 0) {
                $query->whereHas('employee', fn (Builder $q): Builder => $q->where('entity_id', $activeEntityId));
            }
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return OvertimeRequestsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOvertimeRequests::route('/'),
        ];
    }
}
