<?php

namespace App\Filament\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Shared sign-in screen for both the HR/Admin and Employee panels.
 *
 * Only presentation lives here (heading, field icons, remember/forgot row,
 * button label). Authentication itself is inherited from Filament.
 */
abstract class HrisLogin extends BaseLogin
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable
    {
        return 'Sign in to your workspace';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Enter your credentials to continue.';
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                Flex::make([
                    $this->getRememberFormComponent(),
                    Html::make(fn (): ?HtmlString => $this->getForgotPasswordLink())->grow(false),
                ])
                    ->verticalAlignment(VerticalAlignment::Center)
                    ->extraAttributes(['class' => 'km-auth-remember-row']),
            ]);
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

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label('Password')
            ->placeholder('Enter your password')
            ->prefixIcon('heroicon-o-lock-closed')
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required()
            ->string();
    }

    protected function getAuthenticateFormAction(): Action
    {
        return Action::make('authenticate')
            ->label('Sign in to workspace')
            ->icon('heroicon-m-arrow-right')
            ->iconPosition(IconPosition::After)
            ->submit('authenticate');
    }

    protected function getForgotPasswordLink(): ?HtmlString
    {
        if (! filament()->hasPasswordReset()) {
            return null;
        }

        return new HtmlString(
            '<a href="'.e(filament()->getRequestPasswordResetUrl()).'" class="km-auth-forgot-link">'
            .e(__('filament-panels::auth/pages/login.actions.request_password_reset.label'))
            .'</a>'
        );
    }
}
