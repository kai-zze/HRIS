<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Auth\HrisLogin;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Login extends HrisLogin
{
    public function getSubheading(): string|Htmlable|null
    {
        return 'Enter your credentials to access the HR & Admin workspace.';
    }

    public function authenticate(): ?LoginResponse
    {
        $intended = session()->get('url.intended');
        if (is_string($intended) && str_contains($intended, '/portal')) {
            session()->forget('url.intended');
        }

        try {
            return parent::authenticate();
        } catch (ValidationException $e) {
            $data = $this->form->getState();
            $user = User::query()->where('email', $data['email'] ?? '')->first();

            if (
                $user instanceof User
                && ! $user->is_active
                && Hash::check((string) ($data['password'] ?? ''), (string) $user->password)
            ) {
                throw ValidationException::withMessages([
                    'data.email' => 'Your account has been deactivated or locked. Please contact your Super Admin.',
                ]);
            }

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
