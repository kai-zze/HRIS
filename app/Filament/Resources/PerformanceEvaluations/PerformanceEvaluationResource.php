<?php

namespace App\Filament\Resources\PerformanceEvaluations;

use App\Enums\RoleName;
use App\Filament\Resources\PerformanceEvaluations\Pages\CreatePerformanceEvaluation;
use App\Filament\Resources\PerformanceEvaluations\Pages\EditPerformanceEvaluation;
use App\Filament\Resources\PerformanceEvaluations\Pages\ListPerformanceEvaluations;
use App\Filament\Resources\PerformanceEvaluations\Schemas\PerformanceEvaluationForm;
use App\Filament\Resources\PerformanceEvaluations\Tables\PerformanceEvaluationsTable;
use App\Models\PerformanceEvaluation;
use App\Models\User;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PerformanceEvaluationResource extends Resource
{
    protected static ?string $model = PerformanceEvaluation::class;

    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Performance & Talent';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user?->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::HrAdmin->value,
        ]) ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['employee.position', 'evaluationPeriod', 'evaluator']);

        $user = Auth::user();
        if ($user instanceof User && ! $user->isSuperAdmin()) {
            $query->whereHas('employee', fn (Builder $q) => $q->withoutGlobalScopes()->where('entity_id', $user->entity_id ?? -1));
        } elseif ($activeEntityId = app(EntityContextService::class)->activeEntityId()) {
            $query->whereHas('employee', fn (Builder $q) => $q->withoutGlobalScopes()->where('entity_id', $activeEntityId));
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return PerformanceEvaluationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PerformanceEvaluationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPerformanceEvaluations::route('/'),
            'create' => CreatePerformanceEvaluation::route('/create'),
            'edit' => EditPerformanceEvaluation::route('/{record}/edit'),
        ];
    }
}
