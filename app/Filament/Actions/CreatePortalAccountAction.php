<?php

namespace App\Filament\Actions;

use App\Enums\RoleName;
use App\Models\Employee;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class CreatePortalAccountAction
{
    public static function make(): Action
    {
        return Action::make('createPortalAccount')
            ->label('Create Portal Account')
            ->icon('heroicon-o-user-plus')
            ->color('gray')
            ->visible(fn (Employee $record): bool => $record->user_id === null
                && Auth::user() instanceof User
                && (Auth::user()->isSuperAdmin() || Auth::user()->hasRole(RoleName::HrAdmin->value)))
            ->schema([
                TextInput::make('email')
                    ->label('Login Email')
                    ->email()
                    ->required()
                    ->default(fn (Employee $record): ?string => $record->email)
                    ->unique('users', 'email', ignoreRecord: false),
                TextInput::make('password')
                    ->label('Temporary Password')
                    ->required()
                    ->minLength(8)
                    ->default('Password123!'),
            ])
            ->action(function (Employee $record, array $data): void {
                $user = $record->provisionPortalAccount($data['email'], $data['password']);

                Notification::make()
                    ->title('Portal Account Created')
                    ->body("{$record->full_name} can now sign in at /portal/login using {$user->email}.")
                    ->success()
                    ->send();
            });
    }
}
