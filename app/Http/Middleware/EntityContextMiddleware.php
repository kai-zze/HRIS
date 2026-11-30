<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use App\Models\User;
use App\Services\EntityContextService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EntityContextMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $entityContext = app(EntityContextService::class);

        if ($user->hasRole(RoleName::SuperAdmin->value)) {
            $entityId = $request->session()->get(EntityContextService::SESSION_KEY);

            if (! $entityId) {
                $firstEntity = $user->entity_id ?? \App\Models\Entity::query()
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->value('id');

                if ($firstEntity) {
                    $entityContext->setActiveEntity($firstEntity);
                }
            }
        } else {
            $entityContext->setActiveEntity($user->entity_id);
        }

        return $next($request);
    }
}