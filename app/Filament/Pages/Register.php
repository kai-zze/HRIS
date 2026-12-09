<?php

namespace App\Filament\Pages;

use App\Enums\RoleName;
use App\Models\Entity;
use App\Models\User;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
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
        return 'Create HR Admin account';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Register your authorized HR Admin account using your company passkey.';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent()
                    ->label('Full name')
                    ->prefixIcon('heroicon-o-user')
                    ->placeholder('Enter your full name'),
                $this->getEmailFormComponent()
                    ->label('Work email')
                    ->prefixIcon('heroicon-o-envelope')
                    ->placeholder('Enter your work email'),
                Select::make('entity_id')
                    ->label('Company')
                    ->required()
                    ->options(Entity::where('is_active', true)->pluck('short_name', 'id'))
                    ->placeholder('Select company')
                    ->prefixIcon('heroicon-o-building-office-2')
                    ->helperText('You will be registered as an HR Admin for this company.'),
                TextInput::make('passkey')
                    ->label('Company passkey')
                    ->prefixIcon('heroicon-o-key')
                    ->password()
                    ->revealable()
                    ->required()
                    ->placeholder('Enter company passkey')
                    ->helperText('Provided by your Super Admin.')
                    ->maxLength(64),
                $this->getPasswordFormComponent()
                    ->prefixIcon('heroicon-o-lock-closed')
                    ->placeholder('Create a strong password'),
                View::make('filament.auth.password-strength'),
                $this->getPasswordConfirmationFormComponent()
                    ->prefixIcon('heroicon-o-lock-closed')
                    ->placeholder('Re-enter your password'),
                Checkbox::make('declaration')
                    ->label(new HtmlString(
                        '<strong>Declaration</strong> I confirm that I am authorized by my company to register as an HR Admin and will keep employee records confidential.'
                    ))
                    ->accepted()
                    ->validationMessages(['accepted' => 'Please confirm the declaration to continue.'])
                    ->extraFieldWrapperAttributes(['class' => 'km-auth-declaration']),
            ]);
    }

    protected function handleRegistration(array $data): Model
    {
        $rateLimitKey = 'hris:register-passkey:'.request()->ip();

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            throw ValidationException::withMessages([
                'data.passkey' => ["Too many incorrect passkey attempts. Please try again in {$seconds} seconds."],
            ]);
        }

        $entity = Entity::where('id', $data['entity_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if (! $entity->passkey || ! hash_equals($entity->passkey, $data['passkey'])) {
            RateLimiter::hit($rateLimitKey, 60);

            throw ValidationException::withMessages([
                'data.passkey' => ['The company passkey is incorrect.'],
            ]);
        }

        RateLimiter::clear($rateLimitKey);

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
