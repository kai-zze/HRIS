<?php

namespace App\Filament\Support;

use App\Models\Entity;
use App\Models\User;
use App\Services\EntityContextService;
use Filament\Forms\Components\Select;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class EntitySelect
{
    public static function field(string $name = 'entity_id', bool $required = true): Select
    {
        return Select::make($name)
            ->label('Entity')
            ->options(fn (): array => Entity::cachedOptions())
            ->default(function (): ?int {
                $user = Auth::user();
                if ($user instanceof User && ! $user->hasGroupWideAccess()) {
                    return $user->entity_id;
                }

                return app(EntityContextService::class)->activeEntityId();
            })
            ->disabled(fn (): bool => Auth::user() instanceof User && ! Auth::user()->hasGroupWideAccess())
            ->dehydrated()
            ->required($required)
            ->searchable();
    }

    public static function filter(string $name = 'entity_id', ?string $relationship = null): SelectFilter
    {
        $filter = SelectFilter::make($name)
            ->label('Entity')
            ->options(fn (): array => Entity::cachedOptions())
            ->visible(fn (): bool => Auth::user() instanceof User && Auth::user()->hasGroupWideAccess());

        if ($relationship !== null) {
            $filter->query(function (Builder $query, array $data) use ($relationship, $name): Builder {
                if (blank($data['value'] ?? null)) {
                    return $query;
                }

                return $query->whereHas($relationship, fn (Builder $q): Builder => $q->where($name, (int) $data['value']));
            });
        }

        return $filter;
    }
}
