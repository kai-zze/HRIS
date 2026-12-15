<?php

namespace App\Filament\Employee\Pages;

use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Models\Employee;
use App\Models\User;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use UnitEnum;

class MyProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|array $routeMiddleware = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static string|UnitEnum|null $navigationGroup = 'My Self-Service';

    protected static ?string $navigationLabel = 'My Profile & 201 File';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.employee.pages.my-profile';

    public ?array $data = [];

    public ?array $passwordData = [];

    public ?Employee $employee = null;

    protected function getForms(): array
    {
        return [
            'form',
            'passwordForm',
        ];
    }

    public function mount(): void
    {
        $this->employee = auth()->user()?->employeeProfile();

        if ($this->employee) {
            $this->employee->loadMissing([
                'entity',
                'department',
                'position',
                'supervisor',
                'emergencyContacts',
                'documents.media',
            ]);

            $this->form->fill([
                'contact_number' => $this->employee->contact_number,
                'email' => $this->employee->email ?: auth()->user()?->email,
                'residential_address' => $this->employee->residential_address,
                'permanent_address' => $this->employee->permanent_address,
                'signature_path' => $this->employee->signature_path,
                'emergency_contacts' => $this->employee->emergencyContacts->map(fn ($contact) => [
                    'name' => $contact->name,
                    'relationship' => $contact->relationship,
                    'contact_number' => $contact->contact_number,
                    'is_primary' => (bool) $contact->is_primary,
                ])->toArray(),
            ]);
        }
        $this->passwordForm->fill();
    }

    public function passwordForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('passwordData')
            ->components([
                Section::make('Account Password')
                    ->description('Update your Employee Portal sign-in password.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('current_password')
                            ->label('Current Password')
                            ->password()
                            ->revealable()
                            ->required()
                            ->currentPassword(),
                        TextInput::make('new_password')
                            ->label('New Password')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8)
                            ->different('current_password')
                            ->same('new_password_confirmation'),
                        TextInput::make('new_password_confirmation')
                            ->label('Confirm New Password')
                            ->password()
                            ->revealable()
                            ->required(),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Update Contact & Address Information')
                    ->description('Ensure your current residential address and contact number are up-to-date for HR and emergency notifications.')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('contact_number')
                                ->label('Personal Mobile / Contact Number')
                                ->tel()
                                ->required()
                                ->maxLength(30)
                                ->placeholder('+63 917 123 4567'),
                            TextInput::make('email')
                                ->label('Work Email (Read-Only)')
                                ->disabled()
                                ->placeholder('Not assigned')
                                ->default($this->employee?->email ?: auth()->user()?->email),
                            Textarea::make('residential_address')
                                ->label('Current Residential Address')
                                ->rows(2)
                                ->required(),
                            Textarea::make('permanent_address')
                                ->label('Permanent Provincial / Home Address')
                                ->rows(2)
                                ->required(),
                            FileUpload::make('signature_path')
                                ->label('E-Signature (for Digital & Printed ID)')
                                ->disk('public')
                                ->visibility('public')
                                ->image()
                                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                                ->maxSize(5120)
                                ->rule(EmployeeForm::minDimensionsRule(200, 60, 'Signature'))
                                ->directory('employee-signatures')
                                ->helperText('Upload a transparent PNG or clean signature on white paper (min 200×60 px); it appears automatically on your company ID.')
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Emergency Contacts')
                    ->description('Persons to contact in case of emergency.')
                    ->schema([
                        Repeater::make('emergency_contacts')
                            ->hiddenLabel()
                            ->itemLabel(fn (array $state): string => filled($state['name'] ?? null)
                                ? $state['name'] . (filled($state['relationship'] ?? null) ? " ({$state['relationship']})" : '')
                                : 'Emergency Contact')
                            ->schema([
                                TextInput::make('name')
                                    ->label('Contact Full Name')
                                    ->required(),
                                TextInput::make('relationship')
                                    ->label('Relationship')
                                    ->placeholder('e.g. Spouse, Parent, Sibling')
                                    ->required(),
                                TextInput::make('contact_number')
                                    ->label('Phone / Mobile Number')
                                    ->tel()
                                    ->required(),
                            ])
                            ->columns(3)
                            ->defaultItems(1)
                            ->addActionLabel('Add Emergency Contact'),
                    ]),
            ]);
    }

    public function save(): void
    {
        if (! $this->employee) {
            Notification::make()
                ->title('No Employee Record Linked')
                ->body('Your user account is not yet linked to an active employee profile. Please contact HR.')
                ->danger()
                ->send();

            return;
        }

        $data = $this->form->getState();

        $this->employee->update([
            'contact_number' => $data['contact_number'],
            'residential_address' => $data['residential_address'],
            'permanent_address' => $data['permanent_address'],
            'signature_path' => $data['signature_path'] ?? null,
        ]);

        // Sync emergency contacts
        if (isset($data['emergency_contacts'])) {
            $this->employee->emergencyContacts()->delete();
            foreach ($data['emergency_contacts'] as $contact) {
                if (! empty($contact['name'])) {
                    $this->employee->emergencyContacts()->create([
                        'name' => $contact['name'],
                        'relationship' => $contact['relationship'] ?? 'Family',
                        'contact_number' => $contact['contact_number'] ?? '',
                        'is_primary' => $contact['is_primary'] ?? false,
                    ]);
                }
            }
        }

        Notification::make()
            ->title('Profile Updated Successfully')
            ->body('Your contact information and emergency contacts have been updated.')
            ->success()
            ->send();
    }

    public function updatePassword(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $data = $this->passwordForm->getState();
        $hashed = Hash::make($data['new_password']);

        $user->forceFill(['password' => $hashed])->save();

        if (session()->has('password_hash_'.Auth::getDefaultDriver())) {
            session()->put('password_hash_'.Auth::getDefaultDriver(), $hashed);
        }

        $this->passwordForm->fill();

        Notification::make()
            ->title('Password Updated')
            ->body('Your Employee Portal password has been changed.')
            ->success()
            ->send();
    }
}
