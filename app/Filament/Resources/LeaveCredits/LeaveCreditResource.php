<?php

namespace App\Filament\Resources\LeaveCredits;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\LeaveCredits\Pages\CreateLeaveCredit;
use App\Filament\Resources\LeaveCredits\Pages\EditLeaveCredit;
use App\Filament\Resources\LeaveCredits\Pages\ListLeaveCredits;
use App\Filament\Resources\LeaveCredits\Schemas\LeaveCreditForm;
use App\Filament\Resources\LeaveCredits\Tables\LeaveCreditsTable;
use App\Models\LeaveCredit;
use App\Models\User;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class LeaveCreditResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = LeaveCredit::class;

    protected static ?string $navigationLabel = 'Leave Credits';

    protected static ?string $modelLabel = 'Leave Credit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->select([
                'id',
                'employee_id',
                'leave_type_id',
                'year',
                'allocated_days',
                'used_days',
                'pending_days',
                'remaining_days',
            ])
            ->with([
                'employee:id,employee_number,first_name,middle_name,last_name,suffix,entity_id',
                'employee.entity:id,short_name',
                'leaveType:id,name,code',
            ]);

        $user = Auth::user();

        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->where('entity_id', $user->entity_id ?? -1));
        } else {
            $activeEntityId = app(EntityContextService::class)->activeEntityId();

            if ($activeEntityId && $activeEntityId > 0) {
                $query->whereHas('employee', fn (Builder $q) => $q->withoutEntityScope()->where('entity_id', $activeEntityId));
            }
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return LeaveCreditForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeaveCreditsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeaveCredits::route('/'),
            'create' => CreateLeaveCredit::route('/create'),
            'edit' => EditLeaveCredit::route('/{record}/edit'),
        ];
    }
}
