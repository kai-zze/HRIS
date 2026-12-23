<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Enums\CivilStatus;
use App\Enums\DocumentType;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\MovementType;
use App\Enums\RoleName;
use App\Filament\Resources\WorkSchedules\WorkScheduleResource;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\EntityContextService;
use Carbon\Carbon;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('201 File Sections')
                    ->persistTabInQueryString()
                    ->tabs([
                        // Tab 1: Personal Info
                        Tab::make('Personal')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Section::make('Identity & Demographics')
                                    ->columns(3)
                                    ->schema([
                                        TextInput::make('employee_number')
                                            ->label('Employee ID Number')
                                            ->required()
                                            ->unique(Employee::class, 'employee_number', ignoreRecord: true)
                                            ->disabled()
                                            ->dehydrated()
                                            ->default(function () {
                                                $activeId = app(EntityContextService::class)->activeEntityId();

                                                return $activeId ? Employee::generateEmployeeNumber($activeId) : null;
                                            })
                                            ->extraInputAttributes(['class' => 'font-mono font-bold']),
                                        Select::make('entity_id')
                                            ->label('Entity')
                                            ->options(fn () => Entity::query()->pluck('short_name', 'id'))
                                            ->default(fn () => Auth::user()?->entity_id ?? app(EntityContextService::class)->activeEntityId())
                                            ->placeholder('Select company')
                                            ->disabled(fn () => Auth::user() instanceof User && ! Auth::user()->hasGroupWideAccess())
                                            ->dehydrated()
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state) {
                                                if ($state) {
                                                    $set('employee_number', Employee::generateEmployeeNumber((int) $state));
                                                    $set('department_id', null);
                                                    $set('position_id', null);
                                                    $defaultSched = WorkSchedule::withoutGlobalScopes()
                                                        ->where('entity_id', (int) $state)
                                                        ->where('is_active', true)
                                                        ->orderByDesc('is_default')
                                                        ->first();
                                                    $set('work_schedule_id', $defaultSched?->id);
                                                    $set('work_schedule', $defaultSched
                                                        ? sprintf('%s (%s - %s)', $defaultSched->name, Carbon::parse($defaultSched->time_in)->format('g:i A'), Carbon::parse($defaultSched->time_out)->format('g:i A'))
                                                        : 'Monday - Friday (8:00 AM - 5:00 PM)');
                                                }
                                            }),
                                        DatePicker::make('birthdate')
                                            ->required()
                                            ->maxDate(today()->subDay())
                                            ->native(false),
                                        TextInput::make('first_name')->required()->maxLength(100),
                                        TextInput::make('middle_name')->maxLength(100),
                                        TextInput::make('last_name')->required()->maxLength(100),
                                        TextInput::make('suffix')->maxLength(20)->placeholder('Jr., III'),
                                        Select::make('sex')
                                            ->options(Gender::class)
                                            ->required(),
                                        Select::make('civil_status')
                                            ->options(CivilStatus::class)
                                            ->required(),
                                        TextInput::make('contact_number')->tel()->maxLength(50),
                                        TextInput::make('email')
                                            ->email()
                                            ->columnSpan(['default' => 1, 'lg' => 2])
                                            ->required(fn (Get $get): bool => (bool) $get('create_portal_account'))
                                            ->unique(Employee::class, 'email', ignoreRecord: true)
                                            ->rule(fn (Get $get): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                                                if (! $get('create_portal_account') || blank($value)) {
                                                    return;
                                                }

                                                if (User::query()->where('email', $value)->exists()) {
                                                    $fail('A user account with this email already exists.');
                                                }
                                            })
                                            ->maxLength(150),
                                        FileUpload::make('photo_path')
                                            ->label('201 Photo')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->avatar()
                                            ->image()
                                            ->downloadable()
                                            ->extraAttributes(['class' => 'km-doc-upload'])
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->maxSize(10240)
                                            ->rule(self::minDimensionsRule(300, 300, 'ID photo'))
                                            ->directory('employee-photos'),
                                        FileUpload::make('signature_path')
                                            ->label('E-Signature (for ID Card)')
                                            ->disk('public')
                                            ->visibility('public')
                                            ->image()
                                            ->downloadable()
                                            ->columnSpan(['default' => 1, 'lg' => 2])
                                            ->extraAttributes(['class' => 'km-doc-upload'])
                                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                            ->maxSize(5120)
                                            ->rule(self::minDimensionsRule(200, 60, 'Signature'))
                                            ->directory('employee-signatures')
                                            ->helperText('Transparent PNG or clean photo on white paper (min 200×60 px).'),
                                        Textarea::make('residential_address')->rows(2)->columnSpanFull(),
                                        Textarea::make('permanent_address')->rows(2)->columnSpanFull(),
                                    ]),
                            ]),

                        // Tab 2: Employment Details
                        Tab::make('Employment')
                            ->icon('heroicon-o-briefcase')
                            ->schema([
                                Section::make('Assignment & Position')
                                    ->columns(3)
                                    ->schema([
                                        Select::make('department_id')
                                            ->label('Department')
                                            ->options(fn (Get $get) => Department::withoutEntityScope()
                                                ->where('entity_id', $get('entity_id'))
                                                ->pluck('name', 'id'))
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set) => $set('position_id', null)),
                                        Select::make('position_id')
                                            ->label('Position / Job Title')
                                            ->options(fn (Get $get) => Position::withoutEntityScope()
                                                ->where('entity_id', $get('entity_id'))
                                                ->when($get('department_id'), fn ($q, $dept) => $q->where('department_id', $dept))
                                                ->pluck('title', 'id'))
                                            ->searchable()
                                            ->placeholder('Optional — select position'),
                                        Select::make('supervisor_id')
                                            ->label('Immediate Supervisor')
                                            ->options(fn (Get $get, ?Employee $record) => Employee::withoutGlobalScopes()
                                                ->where('entity_id', $get('entity_id'))
                                                ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                                                ->get()
                                                ->pluck('full_name', 'id'))
                                            ->searchable(),
                                        Select::make('employment_status')
                                            ->options(EmploymentStatus::class)
                                            ->default(EmploymentStatus::Probationary)
                                            ->required(),
                                        DatePicker::make('date_hired')
                                            ->default(now())
                                            ->required()
                                            ->native(false),
                                        DatePicker::make('regularization_date')->native(false),
                                        Select::make('work_schedule_id')
                                            ->label('Work schedule')
                                            ->options(fn (Get $get) => WorkSchedule::withoutGlobalScopes()
                                                ->where('entity_id', $get('entity_id'))
                                                ->where('is_active', true)
                                                ->orderByDesc('is_default')
                                                ->get()
                                                ->mapWithKeys(fn (WorkSchedule $ws): array => [
                                                    $ws->id => sprintf(
                                                        '%s (%s - %s)',
                                                        $ws->name,
                                                        Carbon::parse($ws->time_in)->format('g:i A'),
                                                        Carbon::parse($ws->time_out)->format('g:i A'),
                                                    ),
                                                ]))
                                            ->default(function (Get $get): ?int {
                                                $entityId = $get('entity_id') ?? app(EntityContextService::class)->activeEntityId();

                                                return $entityId
                                                    ? WorkSchedule::withoutGlobalScopes()
                                                        ->where('entity_id', $entityId)
                                                        ->where('is_active', true)
                                                        ->orderByDesc('is_default')
                                                        ->value('id')
                                                    : null;
                                            })
                                            ->searchable()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set, $state): void {
                                                $ws = $state ? WorkSchedule::withoutGlobalScopes()->find((int) $state) : null;
                                                $set('work_schedule', $ws
                                                    ? sprintf('%s (%s - %s)', $ws->name, Carbon::parse($ws->time_in)->format('g:i A'), Carbon::parse($ws->time_out)->format('g:i A'))
                                                    : 'Monday - Friday (8:00 AM - 5:00 PM)');
                                            })
                                            ->createOptionForm([
                                                Select::make('shift_template')
                                                    ->label('Shift Template')
                                                    ->options([
                                                        ...WorkScheduleResource::shiftTemplateOptions(),
                                                        'custom' => 'Custom Schedule',
                                                    ])
                                                    ->default('custom')
                                                    ->dehydrated(false)
                                                    ->live()
                                                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                                                        $presets = WorkScheduleResource::shiftTemplates();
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
                                                TextInput::make('name')->required()->placeholder('Opening / Closing / Mid Shift'),
                                                TimePicker::make('time_in')->seconds(false)->required()->default('08:00:00'),
                                                TimePicker::make('time_out')->seconds(false)->required()->default('17:00:00'),
                                                TextInput::make('break_minutes')->numeric()->default(60)->required(),
                                                TextInput::make('grace_period_minutes')->numeric()->default(15)->required(),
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
                                                    ->columns(4),
                                            ])
                                            ->createOptionUsing(function (array $data, Get $get, Set $set): int {
                                                $entityId = (int) ($get('entity_id') ?? Auth::user()?->entity_id ?? app(EntityContextService::class)->activeEntityId());
                                                $ws = WorkSchedule::create([
                                                    ...$data,
                                                    'entity_id' => $entityId,
                                                    'is_default' => false,
                                                    'is_active' => true,
                                                ]);

                                                $set('work_schedule', sprintf(
                                                    '%s (%s - %s)',
                                                    $ws->name,
                                                    Carbon::parse($ws->time_in)->format('g:i A'),
                                                    Carbon::parse($ws->time_out)->format('g:i A'),
                                                ));

                                                return $ws->id;
                                            })
                                            ->required()
                                            ->columnSpan(2),
                                        Hidden::make('work_schedule')
                                            ->default('Monday - Friday (8:00 AM - 5:00 PM)'),
                                        TextInput::make('basic_salary')
                                            ->label('Basic Monthly Salary (PHP)')
                                            ->numeric()
                                            ->minValue(0)
                                            ->prefix('₱')
                                            ->default(0)
                                            ->required(),
                                    ]),
                            ]),

                        // Tab 3: Statutory IDs (Data Privacy Act Encrypted)
                        Tab::make('Gov IDs')
                            ->icon('heroicon-o-lock-closed')
                            ->schema([
                                Section::make('Statutory & Banking (Encrypted at Rest)')
                                    ->description('Protected under RA 10173. Values are masked on directory lists.')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('tin')
                                            ->label('BIR Tax Identification Number (TIN)')
                                            ->placeholder('000-000-000-000')
                                            ->extraInputAttributes(['class' => 'font-mono']),
                                        TextInput::make('sss_number')
                                            ->label('Social Security System (SSS) No.')
                                            ->placeholder('00-0000000-0')
                                            ->extraInputAttributes(['class' => 'font-mono']),
                                        TextInput::make('philhealth_number')
                                            ->label('PhilHealth Identification No.')
                                            ->placeholder('00-000000000-0')
                                            ->extraInputAttributes(['class' => 'font-mono']),
                                        TextInput::make('pagibig_number')
                                            ->label('Pag-IBIG / HDMF MID No.')
                                            ->placeholder('0000-0000-0000')
                                            ->extraInputAttributes(['class' => 'font-mono']),
                                        TextInput::make('bank_name')
                                            ->label('Payroll Bank Name')
                                            ->placeholder('BDO / BPI / Metrobank'),
                                        TextInput::make('bank_account_number')
                                            ->label('Bank Account Number')
                                            ->extraInputAttributes(['class' => 'font-mono']),
                                    ]),
                            ]),

                        // Tab 4: Emergency Contacts, Dependents & Background
                        Tab::make('Contacts & Background')
                            ->icon('heroicon-o-user-group')
                            ->schema([
                                Section::make('Emergency Contacts')
                                    ->schema([
                                        Repeater::make('emergencyContacts')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(3)
                                            ->schema([
                                                TextInput::make('name')->required(),
                                                TextInput::make('relationship')->required(),
                                                TextInput::make('contact_number')->tel()->required(),
                                                TextInput::make('alternate_contact')->tel(),
                                                TextInput::make('address')->columnSpan(2),
                                            ]),
                                    ]),
                                Section::make('Family Dependents')
                                    ->schema([
                                        Repeater::make('dependents')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(3)
                                            ->schema([
                                                TextInput::make('name')->required(),
                                                TextInput::make('relationship')->required(),
                                                DatePicker::make('birthdate')->native(false),
                                                Toggle::make('is_tax_dependent')->label('Qualified Tax Dependent')->default(true),
                                            ]),
                                    ]),
                                Section::make('Education Background')
                                    ->schema([
                                        Repeater::make('educationRecords')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(4)
                                            ->schema([
                                                Select::make('level')
                                                    ->options([
                                                        'College' => 'College / University',
                                                        'Vocational' => 'Vocational / TESDA',
                                                        'High School' => 'High School',
                                                        'Post-Graduate' => 'Post-Graduate / Masters',
                                                    ])->required(),
                                                TextInput::make('school_name')->required(),
                                                TextInput::make('degree_or_course')->placeholder('BS Computer Science'),
                                                TextInput::make('year_graduated')->placeholder('2022'),
                                            ]),
                                    ]),
                                Section::make('Previous Employment History')
                                    ->schema([
                                        Repeater::make('workHistories')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(3)
                                            ->schema([
                                                TextInput::make('company_name')->required(),
                                                TextInput::make('position_title')->required(),
                                                DatePicker::make('start_date')->required()->native(false),
                                                DatePicker::make('end_date')
                                                    ->afterOrEqual('start_date')
                                                    ->native(false),
                                                TextInput::make('reason_for_leaving')->columnSpan(2),
                                            ]),
                                    ]),
                            ]),

                        // Tab 5: 201 Documents
                        Tab::make('201 Files')
                            ->icon('heroicon-o-document-duplicate')
                            ->schema([
                                Section::make('Employee Uploaded Documents')
                                    ->description('Contracts, clearances, medical certificates, and TESDA certifications.')
                                    ->schema([
                                        Repeater::make('documents')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(3)
                                            ->schema([
                                                Select::make('document_type')
                                                    ->options(DocumentType::class)
                                                    ->required(),
                                                TextInput::make('title')->required()->placeholder('e.g. 2026 NBI Clearance'),
                                                FileUpload::make('file_path')
                                                    ->label('Document File')
                                                    ->disk('public')
                                                    ->visibility('public')
                                                    ->directory('employee-201-docs')
                                                    ->storeFileNamesIn('file_name')
                                                    ->acceptedFileTypes([
                                                        'application/pdf',
                                                        'image/jpeg',
                                                        'image/png',
                                                        'image/webp',
                                                        'application/msword',
                                                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                                    ])
                                                    ->maxSize(10240)
                                                    ->rule(self::minDimensionsRule(400, 300, 'Document image'))
                                                    ->downloadable()
                                                    ->extraFieldWrapperAttributes(['class' => 'km-doc-upload']),
                                                DatePicker::make('issue_date')->native(false),
                                                DatePicker::make('expiry_date')->native(false),
                                                TextInput::make('remarks')->columnSpanFull(),
                                            ]),
                                    ]),
                            ]),

                        // Tab 6: Movements & Offboarding (Edit only)
                        Tab::make('Movements & Exit')
                            ->icon('heroicon-o-arrows-right-left')
                            ->visibleOn('edit')
                            ->schema([
                                Section::make('Inter-Company Transfers & Position History')
                                    ->description('Tracks movement across the 4 group companies, salary adjustments, and promotions.')
                                    ->schema([
                                        Repeater::make('movements')
                                            ->relationship()
                                            ->defaultItems(0)
                                            ->collapsible()
                                            ->columns(3)
                                            ->schema([
                                                Select::make('movement_type')
                                                    ->options(MovementType::class)
                                                    ->required(),
                                                DatePicker::make('effective_date')->required()->native(false),
                                                Select::make('to_entity_id')
                                                    ->label('Transfer Destination Entity')
                                                    ->options(function () {
                                                        $user = Auth::user();
                                                        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
                                                            return Entity::query()
                                                                ->whereKey($user->entity_id ?? -1)
                                                                ->pluck('short_name', 'id');
                                                        }

                                                        return Entity::cachedOptions();
                                                    })
                                                    ->live()
                                                    ->afterStateUpdated(function (Set $set): void {
                                                        $set('to_department_id', null);
                                                        $set('to_position_id', null);
                                                    })
                                                    ->searchable(),
                                                Select::make('to_department_id')
                                                    ->label('Target Department')
                                                    ->options(function (Get $get, ?Employee $record) {
                                                        $entityId = $get('to_entity_id') ?? $record?->entity_id ?? Auth::user()?->entity_id;

                                                        return Department::withoutEntityScope()
                                                            ->when($entityId, fn ($q) => $q->where('entity_id', (int) $entityId))
                                                            ->pluck('name', 'id');
                                                    })
                                                    ->live()
                                                    ->afterStateUpdated(fn (Set $set) => $set('to_position_id', null))
                                                    ->searchable(),
                                                Select::make('to_position_id')
                                                    ->label('New Position')
                                                    ->options(function (Get $get, ?Employee $record) {
                                                        $entityId = $get('to_entity_id') ?? $record?->entity_id ?? Auth::user()?->entity_id;
                                                        $deptId = $get('to_department_id');

                                                        return Position::withoutEntityScope()
                                                            ->when($entityId, fn ($q) => $q->where('entity_id', (int) $entityId))
                                                            ->when($deptId, fn ($q) => $q->where('department_id', (int) $deptId))
                                                            ->pluck('title', 'id');
                                                    })
                                                    ->searchable(),
                                                TextInput::make('new_salary')
                                                    ->label('Adjusted Salary (PHP)')
                                                    ->numeric()
                                                    ->minValue(0)
                                                    ->prefix('₱'),
                                                Textarea::make('remarks')->columnSpanFull()->rows(2),
                                            ]),
                                    ]),
                                Section::make('Clearance & Separation Checklist')
                                    ->columns(2)
                                    ->schema([
                                        DatePicker::make('separation_date')->native(false),
                                        Select::make('separation_type')
                                            ->options([
                                                'resignation' => 'Voluntary Resignation',
                                                'end_of_contract' => 'End of Contract / Probation',
                                                'termination' => 'Termination / Authorized Cause',
                                                'retirement' => 'Retirement',
                                            ]),
                                        Textarea::make('separation_reason')->rows(2)->columnSpanFull(),
                                        Toggle::make('clearance_completed')
                                            ->label('Company Clearance Signed & Completed')
                                            ->default(false)
                                            ->dehydrateStateUsing(fn (?bool $state): bool => (bool) $state),
                                        Select::make('final_pay_status')
                                            ->options([
                                                'pending' => 'Pending Computation',
                                                'processing' => 'Processing / Audit',
                                                'released' => 'Released to Employee',
                                            ])
                                            ->default('pending')
                                            ->selectablePlaceholder(false)
                                            ->dehydrateStateUsing(fn (?string $state): string => $state ?: 'pending'),
                                    ]),
                            ]),

                        // Tab 7: Portal Access
                        Tab::make('Portal')
                            ->icon('heroicon-o-key')
                            ->schema([
                                Section::make('Employee Portal Access')
                                    ->description('Link an existing user account or provision a new portal login for this employee.')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('user_id')
                                            ->label('Linked User Account')
                                            ->relationship(
                                                name: 'user',
                                                titleAttribute: 'email',
                                                modifyQueryUsing: function ($query) {
                                                    $auth = Auth::user();
                                                    if (! $auth instanceof User) {
                                                        return $query->whereRaw('1 = 0');
                                                    }
                                                    if (! $auth->isSuperAdmin()) {
                                                        $query->whereDoesntHave('roles', fn ($q) => $q->where('name', RoleName::Owner->value));
                                                    }
                                                    if (! $auth->hasGroupWideAccess()) {
                                                        $query->where('entity_id', $auth->entity_id ?? -1);
                                                    }

                                                    return $query;
                                                },
                                            )
                                            ->getOptionLabelFromRecordUsing(fn (User $record): string => "{$record->name} ({$record->email})")
                                            ->searchable(['name', 'email'])
                                            ->preload()
                                            ->nullable()
                                            ->visible(fn (Get $get): bool => ! (bool) $get('create_portal_account'))
                                            ->helperText('Link an existing HR, Admin, or Employee login to this 201 file.')
                                            ->columnSpanFull(),
                                        Toggle::make('create_portal_account')
                                            ->label('Create Employee Portal Account')
                                            ->helperText('Allows this employee to sign in at /portal/login using the email entered in Personal Information.')
                                            ->default(false)
                                            ->visibleOn('create')
                                            ->live(),
                                        TextInput::make('portal_password')
                                            ->label('Temporary Password')
                                            ->password()
                                            ->revealable()
                                            ->default('Password123!')
                                            ->minLength(8)
                                            ->required(fn (Get $get): bool => (bool) $get('create_portal_account'))
                                            ->visible(fn (Get $get, string $operation): bool => $operation === 'create' && (bool) $get('create_portal_account')),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function minDimensionsRule(int $minWidth, int $minHeight, string $label): \Closure
    {
        return static function () use ($minWidth, $minHeight, $label): \Closure {
            return static function (string $attribute, mixed $value, \Closure $fail) use ($minWidth, $minHeight, $label): void {
                if (! is_object($value) || ! method_exists($value, 'getRealPath')) {
                    return;
                }

                $mime = method_exists($value, 'getMimeType') ? (string) $value->getMimeType() : '';
                if (! str_starts_with($mime, 'image/')) {
                    return;
                }

                $size = @getimagesize($value->getRealPath());
                if ($size && ($size[0] < $minWidth || $size[1] < $minHeight)) {
                    $fail("{$label} resolution ({$size[0]}×{$size[1]}) is too low. Upload at least {$minWidth}×{$minHeight} px.");
                }
            };
        };
    }
}
