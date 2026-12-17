<?php

namespace App\Filament\Pages;

use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;

class EditProfile extends BaseEditProfile
{
    public function getTitle(): string|Htmlable
    {
        return 'My Profile';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->getUser())
            ->operation('edit')
            ->statePath('data')
            ->components([
                Section::make('Account Details')
                    ->description('Update your personal details and password.')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('avatar_path')
                            ->label('Profile Picture')
                            ->disk('public')
                            ->directory('user-avatars')
                            ->visibility('public')
                            ->avatar()
                            ->image()
                            ->imageEditor()
                            ->maxSize(5120)
                            ->columnSpanFull(),
                        $this->getNameFormComponent(),
                        $this->getEmailFormComponent(),
                        TextInput::make('entity_name')
                            ->label('Assigned Entity')
                            ->disabled()
                            ->dehydrated(false)
                            ->formatStateUsing(fn (): string => $this->getUser()->entity?->short_name ?? 'Global (All Entities)'),
                        $this->getPasswordFormComponent(),
                        $this->getPasswordConfirmationFormComponent(),
                        $this->getCurrentPasswordFormComponent(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                View::make('filament.admin.components.profile-welcome'),
                $this->getFormContentComponent(),
                ...Arr::wrap($this->getMultiFactorAuthenticationContentComponent()),
            ]);
    }
}
