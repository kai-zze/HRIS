<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\IconPosition;
use Illuminate\Contracts\Support\Htmlable;

class HrisRequestPasswordReset extends BaseRequestPasswordReset
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        return 'Forgot your password?';
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        return "Enter your work email and we'll send you a reset link.";
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Work email')
            ->placeholder('Enter your work email')
            ->prefixIcon('heroicon-o-envelope')
            ->email()
            ->required()
            ->autocomplete('email')
            ->autofocus();
    }

    protected function getRequestFormAction(): Action
    {
        return Action::make('request')
            ->label('Send reset link')
            ->icon('heroicon-m-arrow-right')
            ->iconPosition(IconPosition::After)
            ->submit('request');
    }
}
