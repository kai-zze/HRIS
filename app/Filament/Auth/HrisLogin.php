<?php

namespace App\Filament\Auth;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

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

    public function authenticate(): ?LoginResponse
    {
        $currentPanelId = Filament::getCurrentPanel()?->getId();
        $intended = session()->get('url.intended');

        if (is_string($intended) && $currentPanelId === 'admin' && str_contains($intended, '/portal')) {
            session()->forget('url.intended');
        }

        try {
            $response = parent::authenticate();
            $user = Filament::auth()->user();

            if (
                $currentPanelId === 'portal'
                && $user instanceof User
                && $user->canAccessPanel(Filament::getPanel('admin'))
            ) {
                session()->forget('url.intended');

                return $this->redirectToPanel('/admin');
            }

            return $response;
        } catch (ValidationException $e) {
            $data = $this->form->getState();
            $email = trim((string) ($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            $remember = (bool) ($data['remember'] ?? false);

            $user = $email === ''
                ? null
                : User::withTrashed()
                    ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
                    ->first();

            if (! $user instanceof User || ! Hash::check($password, (string) $user->password)) {
                throw $e;
            }

            if ($user->trashed() || ! $user->is_active) {
                throw ValidationException::withMessages([
                    'data.email' => 'Your account has been deactivated or locked. Please contact your system Owner.',
                ]);
            }

            if ($user->canAccessPanel(Filament::getPanel('admin'))) {
                Filament::auth()->login($user, $remember);
                session()->regenerate();
                session()->forget('url.intended');

                return $this->redirectToPanel('/admin');
            }

            if ($user->canAccessPanel(Filament::getPanel('portal'))) {
                Filament::auth()->login($user, $remember);
                session()->regenerate();

                return $this->redirectToPanel('/portal');
            }

            throw ValidationException::withMessages([
                'data.email' => 'Your account has no workspace access yet. Please contact your system Owner.',
            ]);
        }
    }

    private function redirectToPanel(string $path): LoginResponse
    {
        return new class($path) implements LoginResponse
        {
            public function __construct(private readonly string $path) {}

            public function toResponse($request)
            {
                return redirect()->to($this->path);
            }
        };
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
            ->autocomplete('off')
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
            ->autocomplete('off')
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
