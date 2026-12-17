<?php

namespace App\Filament\Resources\WorkSchedules;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\WorkSchedules\Pages\CreateWorkSchedule;
use App\Filament\Resources\WorkSchedules\Pages\EditWorkSchedule;
use App\Filament\Resources\WorkSchedules\Pages\ListWorkSchedules;
use App\Filament\Resources\WorkSchedules\RelationManagers\EmployeesRelationManager;
use App\Models\Entity;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\EntityContextService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class WorkScheduleResource extends Resource
{
    use RestrictsToHrAndSuperAdmin;

    protected static ?string $model = WorkSchedule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    /**
     * Pre-configured shift template definitions keyed by template identifier.
     *
     * @return array<string, array{
     *     label: string,
     *     name: string,
     *     time_in: string,
     *     time_out: string,
     *     break_minutes: int,
     *     grace_period_minutes: int,
     *     working_days: list<string>,
     * }>
     */
    public static function shiftTemplates(): array
    {
        return [
            'opening' => [
                'label' => 'Opening (7:00 AM – 4:00 PM)',
                'name' => 'Opening',
                'time_in' => '07:00:00',
                'time_out' => '16:00:00',
                'break_minutes' => 60,
                'grace_period_minutes' => 15,
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            ],
            'mid' => [
                'label' => 'Mid Shift (11:00 AM – 8:00 PM)',
                'name' => 'Mid Shift',
                'time_in' => '11:00:00',
                'time_out' => '20:00:00',
                'break_minutes' => 60,
                'grace_period_minutes' => 15,
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            ],
            'closing' => [
                'label' => 'Closing (3:00 PM – 12:00 AM)',
                'name' => 'Closing',
                'time_in' => '15:00:00',
                'time_out' => '00:00:00',
                'break_minutes' => 60,
                'grace_period_minutes' => 15,
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
            ],
            'regular' => [
                'label' => 'Regular Day (8:00 AM – 5:00 PM)',
                'name' => 'Regular Day Shift',
                'time_in' => '08:00:00',
                'time_out' => '17:00:00',
                'break_minutes' => 60,
                'grace_period_minutes' => 15,
                'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
            ],
        ];
    }

    /**
     * Dropdown options for built-in shift templates.
     *
     * @return array<string, string>
     */
    public static function shiftTemplateOptions(): array
    {
        return collect(static::shiftTemplates())
            ->mapWithKeys(fn (array $template, string $key): array => [$key => $template['label']])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Work Schedule / Shift Setup')
                    ->columns(3)
                    ->schema([
                        Select::make('entity_id')
                            ->label('Entity')
                            ->options(fn () => Entity::pluck('short_name', 'id'))
                            ->default(fn () => Auth::user()?->entity_id ?? app(EntityContextService::class)->activeEntityId())
                            ->disabled(fn () => Auth::user() instanceof User && ! Auth::user()->hasGroupWideAccess())
                            ->dehydrated()
                            ->required(),
                        Select::make('shift_template')
                            ->label('Shift Template')
                            ->options([
                                ...static::shiftTemplateOptions(),
                                'custom' => 'Custom Schedule',
                            ])
                            ->default('custom')
                            ->dehydrated(false)
                            ->live()
                            ->visibleOn('create')
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $presets = static::shiftTemplates();

                                if (! isset($presets[$state])) {
                                    return;
                                }

                                foreach ($presets[$state] as $field => $value) {
                                    if ($field === 'label') {
                                        continue;
                                    }
                                    $set($field, $value);
                                }
                            }),
                        TextInput::make('name')->required()->placeholder('Opening / Closing / Regular Day Shift'),
                        TimePicker::make('time_in')->seconds(false)->required()->default('08:00:00'),
                        TimePicker::make('time_out')->seconds(false)->required()->default('17:00:00'),
                        TextInput::make('break_minutes')->numeric()->default(60)->required(),
                        TextInput::make('grace_period_minutes')->numeric()->default(15)->required(),
                        Toggle::make('is_default')->label('Default Entity Schedule')->default(false),
                        Toggle::make('is_active')->label('Active Schedule')->default(true),
                        CheckboxList::make('working_days')
                            ->label('Working Days')
                            ->options([
                                'mon' => 'Monday',
                                'tue' => 'Tuesday',
                                'wed' => 'Wednesday',
                                'thu' => 'Thursday',
                                'fri' => 'Friday',
                                'sat' => 'Saturday',
                                'sun' => 'Sunday',
                            ])
                            ->default(['mon', 'tue', 'wed', 'thu', 'fri'])
                            ->columns(5)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Schedule Name')->searchable()->weight('bold'),
                TextColumn::make('entity.short_name')->label('Entity')->sortable(),
                TextColumn::make('time_in')->time('g:i A'),
                TextColumn::make('time_out')->time('g:i A'),
                TextColumn::make('grace_period_minutes')->label('Grace')->formatStateUsing(fn ($state) => "{$state}m"),
                TextColumn::make('employees_count')
                    ->counts('employees')
                    ->label('Employees')
                    ->sortable()
                    ->alignCenter(),
                IconColumn::make('is_default')->label('Default')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            EmployeesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkSchedules::route('/'),
            'create' => CreateWorkSchedule::route('/create'),
            'edit' => EditWorkSchedule::route('/{record}/edit'),
        ];
    }
}
