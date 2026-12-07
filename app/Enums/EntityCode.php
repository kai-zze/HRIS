<?php

namespace App\Enums;

use Filament\Support\Colors\Color;

enum EntityCode: string
{
    case Stc = 'STC';
    case KnoahMari = 'KNOAH';
    case RedGoose = 'REDGOOSE';
    case Petc = 'PETC';

    public function defaultName(): string
    {
        return match ($this) {
            self::Stc => 'KM100 Skills and Training Center, Inc.',
            self::KnoahMari => 'Knoah Mari',
            self::RedGoose => 'Red Goose',
            self::Petc => 'KM100 PETC Private Emission Testing Center',
        };
    }

    public function shortName(): string
    {
        return match ($this) {
            self::Stc => 'STC',
            self::KnoahMari => 'Knoah Mari',
            self::RedGoose => 'Red Goose',
            self::Petc => 'PETC',
        };
    }

    public function brandHex(): string
    {
        return match ($this) {
            self::Stc => '#F2851D',
            self::KnoahMari => '#1F8090',
            self::RedGoose => '#E02020',
            self::Petc => '#204090',
        };
    }

    public function brandAccessibleHex(): string
    {
        return match ($this) {
            self::Stc => '#C2620A',
            self::KnoahMari => '#155E6B',
            self::RedGoose => '#B91C1C',
            self::Petc => '#17327A',
        };
    }

    public function brandSoftHex(): string
    {
        return match ($this) {
            self::Stc => '#FFF7ED',
            self::KnoahMari => '#F0FDFA',
            self::RedGoose => '#FEF2F2',
            self::Petc => '#EFF6FF',
        };
    }

    /**
     * @return array<int|string, string>
     */
    public function filamentPrimary(): array
    {
        return Color::hex($this->brandHex());
    }

    /**
     * @return array<int, string>
     */
    public function chartPalette(): array
    {
        return match ($this) {
            self::Stc => ['#F2851D', '#3B3B3D', '#FB923C', '#9A3412'],
            self::KnoahMari => ['#1F8090', '#155E6B', '#2DD4BF', '#0F172A'],
            self::RedGoose => ['#E02020', '#991B1B', '#F87171', '#27272A'],
            self::Petc => ['#204090', '#F2851D', '#3B82F6', '#1E293B'],
        };
    }
}
