<?php

namespace App\Filament\Resources\WorkSchedules;

use App\Filament\Concerns\RestrictsToHrAndSuperAdmin;
use App\Filament\Resources\WorkSchedules\Pages\CreateWorkSchedule;
use App\Filament\Resources\WorkSchedules\Pages\EditWorkSchedule;
use App\Filament\Resources\WorkSchedules\Pages\ListWorkSchedules;
use App\Models\Entity;
use App\Models\User;
use App\Models\WorkSchedule;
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

    protected static string|UnitEnum|null $navigationGroup = 'Time & Leave';

    protected static ?int $navigationSort = 1;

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
                            ->default(fn () => Auth::user()?->entity_id)
                            ->disabled(fn () => Auth::user() instanceof User && ! Auth::user()->hasGroupWideAccess())
                            ->dehydrated()
                            ->required(),
                        Select::make('shift_template')
                            ->label('Shift Template')
                            ->options([
                                'opening' => 'Opening (7:00 AM – 4:00 PM)',
                                'closing' => 'Closing (1:00 PM – 10:00 PM)',
                                'regular' => 'Regular Day (8:00 AM – 5:00 PM)',
                                'custom' => 'Custom Schedule',
                            ])
                            ->default('custom')
                            ->dehydrated(false)
                            ->live()
                            ->visibleOn('create')
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $presets = [
                                    'opening' => [
                                        'name' => 'Opening',
                                        'time_in' => '07:00:00',
                                        'time_out' => '16:00:00',
                                        'break_minutes' => 60,
                                        'grace_period_minutes' => 15,
                                        'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                                    ],
                                    'closing' => [
                                        'name' => 'Closing',
                                        'time_in' => '13:00:00',
                                        'time_out' => '22:00:00',
                                        'break_minutes' => 60,
                                        'grace_period_minutes' => 15,
                                        'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri', 'sat'],
                                    ],
                                    'regular' => [
                                        'name' => 'Regular Day Shift',
                                        'time_in' => '08:00:00',
                                        'time_out' => '17:00:00',
                                        'break_minutes' => 60,
                                        'grace_period_minutes' => 15,
                                        'working_days' => ['mon', 'tue', 'wed', 'thu', 'fri'],
                                    ],
                                ];

                                if (! isset($presets[$state])) {
                                    return;
                                }

                                foreach ($presets[$state] as $field => $value) {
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

    public static function getPages(): array
    {
        return [
            'index' => ListWorkSchedules::route('/'),
            'create' => CreateWorkSchedule::route('/create'),
            'edit' => EditWorkSchedule::route('/{record}/edit'),
        ];
    }
}
