<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum IdIssuanceStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Replaced = 'replaced';
    case Revoked = 'revoked';
    case Expired = 'expired';
    case Lost = 'lost';

    public function getLabel(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Replaced => 'Replaced',
            self::Revoked => 'Revoked',
            self::Expired => 'Expired',
            self::Lost => 'Lost',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Active => 'success',
            self::Replaced => 'gray',
            self::Revoked, self::Lost => 'danger',
            self::Expired => 'warning',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Active;
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Replaced, self::Revoked, self::Expired, self::Lost], true);
    }
}
