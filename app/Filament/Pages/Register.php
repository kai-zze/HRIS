<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Register extends BaseRegister
{
    protected Width|string|null $maxWidth = Width::Large;

    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable
    {
        return 'Create HR Admin Account';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Enter your company passkey provided by the Super Admin to get started.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('entity_id')
                            ->label('Company')
                            ->required()
                            ->options(Entity::where('is_active', true)->pluck('short_name', 'id'))
                            ->placeholder('Select company'),
                        TextInput::make('passkey')
                            ->label('Company Passkey')
                            ->password()
                            ->revealable()
                            ->required()
                            ->placeholder('Enter passkey')
                            ->maxLength(64),
                    ]),
                $this->getNameFormComponent()
                    ->placeholder('Juan Dela Cruz'),
                $this->getEmailFormComponent()
                    ->placeholder('hr@company.ph'),
                Grid::make(['default' => 1, 'sm' => 2])
                    ->schema([
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                    ]),
            ]);
    }

    protected function handleRegistration(array $data): Model
    {
        $entity = Entity::where('id', $data['entity_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if (! $entity->passkey || ! hash_equals($entity->passkey, $data['passkey'])) {
            throw ValidationException::withMessages([
                'data.passkey' => ['The company passkey is incorrect.'],
            ]);
        }

        $user = User::create([
            'entity_id' => $entity->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => true,
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $user->syncRoles([RoleName::HrAdmin->value]);

        Notification::make()
            ->title('Registration Successful')
            ->body("Welcome, {$user->name}! Signed in as HR Admin for {$entity->name}.")
            ->success()
            ->send();

        return $user;
    }
}
