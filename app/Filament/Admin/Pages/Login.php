<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    #[Unexposed]
    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable
    {
        return 'Welcome back';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Sign in to the HR & Admin workspace to manage employees, attendance, and payroll.';
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            return parent::authenticate();
        } catch (ValidationException $e) {
            $data = $this->form->getState();
            $user = User::query()->where('email', $data['email'] ?? '')->first();

            if (
                $user instanceof User
                && $user->is_active
                && Hash::check((string) ($data['password'] ?? ''), (string) $user->password)
                && ! $user->canAccessPanel(Filament::getPanel('admin'))
                && $user->canAccessPanel(Filament::getPanel('portal'))
            ) {
                Filament::auth()->login($user, (bool) ($data['remember'] ?? false));
                session()->regenerate();

                Notification::make()
                    ->title('Redirected to Employee Portal')
                    ->body("Signed in as {$user->name} (Employee).")
                    ->info()
                    ->send();

                return new class implements LoginResponse
                {
                    public function toResponse($request)
                    {
                        return redirect()->to('/portal');
                    }
                };
            }

            throw $e;
        }
    }
}
