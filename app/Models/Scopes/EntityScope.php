<?php

namespace App\Models\Scopes;

use App\Models\User;
use App\Services\EntityContextService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class EntityScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::hasUser()) {
            return;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $column = $model->qualifyColumn('entity_id');
        $includeGlobal = method_exists($model, 'includesGlobalEntityRecords')
            && $model->includesGlobalEntityRecords();

        $applyScope = static function (Builder $query, int $entityId) use ($column, $includeGlobal): void {
            if ($includeGlobal) {
                $query->where(function (Builder $q) use ($column, $entityId): void {
                    $q->where($column, $entityId)->orWhereNull($column);
                });

                return;
            }

            $query->where($column, $entityId);
        };

        if (! $user->hasGroupWideAccess()) {
            $applyScope($builder, $user->entity_id ?? -1);

            return;
        }

        $activeEntityId = app(EntityContextService::class)->activeEntityId();

        if ($activeEntityId !== null && $activeEntityId > 0) {
            $applyScope($builder, $activeEntityId);
        }
    }
}
