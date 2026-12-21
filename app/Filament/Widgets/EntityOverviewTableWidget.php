<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\HasSkeletonPlaceholder;
use App\Models\Entity;
use App\Services\EntityContextService;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class EntityOverviewTableWidget extends TableWidget
{
    use HasSkeletonPlaceholder;

    protected static ?bool $isLazyLoaded = false;

    protected static bool $isLazy = false;

    protected ?string $placeholderHeight = '20rem';

    /**
     * @return array<string, mixed>
     */
    protected function skeletonData(): array
    {
        return ['rows' => 4];
    }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $cacheKey = 'hris.widget.entity_overview.'.($activeEntityId ?? 'all');

        /** @var array<int, int> $cachedIds */
        $cachedIds = Cache::remember($cacheKey, 120, function () use ($activeEntityId): array {
            $query = Entity::query()->orderBy('id');

            if ($activeEntityId !== null && $activeEntityId > 0) {
                $query->whereKey($activeEntityId);
            }

            return $query->pluck('id')->all();
        });

        return $table
            ->heading('Headcount & Structure by KM100 Entity')
            ->description('Live headcount and 201 employee distribution across all corporate group companies.')
            ->query(function () use ($cachedIds): Builder {
                if ($cachedIds === []) {
                    return Entity::query()->whereRaw('1 = 0');
                }

                return Entity::query()->whereKey($cachedIds)->withCount([
                    'departments' => fn (Builder $q) => $q->where('is_active', true),
                    'positions' => fn (Builder $q) => $q->where('is_active', true),
                    'employees',
                    'users as total_accounts' => fn (Builder $q) => $q->where('is_active', true),
                ])->orderBy('id');
            })
            ->paginated(false)
            ->columns([
                TextColumn::make('code')
                    ->label('Code')
                    ->fontFamily('mono'),
                TextColumn::make('name')
                    ->label('Company / Entity')
                    ->description(fn (Entity $record): string => $record->short_name)
                    ->wrap(),
                TextColumn::make('departments_count')
                    ->label('Departments')
                    ->numeric()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('positions_count')
                    ->label('Positions')
                    ->numeric()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('employees_count')
                    ->label('201 Headcount')
                    ->numeric()
                    ->alignCenter()
                    ->weight('bold')
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                TextColumn::make('total_accounts')
                    ->label('User Accounts')
                    ->numeric()
                    ->alignCenter()
                    ->extraCellAttributes(['class' => 'tabular-nums']),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->alignCenter(),
            ])
            ->paginated(false);
    }
}
