<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Register extends BaseRegister
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('entity_id')
                    ->label('Company')
                    ->required()
                    ->options(Entity::where('is_active', true)->pluck('name', 'id'))
                    ->placeholder('Select your company'),
                TextInput::make('passkey')
                    ->label('Company Passkey')
                    ->password()
                    ->revealable()
                    ->required()
                    ->maxLength(64),
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    protected function handleRegistration(array $data): Model
    {
        $entity = Entity::where('id', $data['entity_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if (! $entity->passkey || ! hash_equals($entity->passkey, $data['passkey'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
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

        return $user;
    }
}
