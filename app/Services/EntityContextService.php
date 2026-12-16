<?php

namespace App\Services;

use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class EntityContextService
{
    public const SESSION_KEY = 'km100_active_entity_id';

    private ?Entity $resolvedActiveEntity = null;

    private bool $hasResolvedActiveEntity = false;

    public function activeEntityId(): ?int
    {
        $user = Auth::hasUser() ? Auth::user() : null;

        if (! $user instanceof User) {
            return null;
        }

        if (! $user->hasGroupWideAccess()) {
            return $user->entity_id ? (int) $user->entity_id : -1;
        }

        if (! app()->bound('session') || ! session()->isStarted()) {
            return null;
        }

        $entityId = session(self::SESSION_KEY);

        return $entityId ? (int) $entityId : null;
    }

    public function activeEntity(): ?Entity
    {
        if ($this->hasResolvedActiveEntity) {
            return $this->resolvedActiveEntity;
        }

        $entityId = $this->activeEntityId();

        $this->hasResolvedActiveEntity = true;

        if (! $entityId || $entityId < 1) {
            return $this->resolvedActiveEntity = null;
        }

        return $this->resolvedActiveEntity = Entity::query()->find($entityId);
    }

    public function setActiveEntity(?int $entityId): void
    {
        $user = Auth::user();

        if (! $user instanceof User || ! $user->hasGroupWideAccess()) {
            return;
        }

        $this->hasResolvedActiveEntity = false;
        $this->resolvedActiveEntity = null;

        if ($entityId === null || $entityId <= 0) {
            session()->forget(self::SESSION_KEY);

            return;
        }

        if (Entity::query()->whereKey($entityId)->exists()) {
            session()->put(self::SESSION_KEY, $entityId);
        }
    }

    public function isScopedToSingleEntity(): bool
    {
        $entityId = $this->activeEntityId();

        return $entityId !== null && $entityId > 0;
    }

    public function canSwitchEntities(?User $user = null): bool
    {
        $user ??= Auth::hasUser() ? Auth::user() : null;

        return $user instanceof User && $user->hasGroupWideAccess();
    }

    /**
     * Restrict a query to the current user's assigned entity or active group-wide scope.
     */
    public function scopeQuery(Builder $query, string $column = 'entity_id'): Builder
    {
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasGroupWideAccess()) {
            return $query->where($column, $user->entity_id ?? -1);
        }

        $activeEntityId = $this->activeEntityId();
        if ($activeEntityId && $activeEntityId > 0) {
            return $query->where($column, $activeEntityId);
        }

        return $query;
    }
}
