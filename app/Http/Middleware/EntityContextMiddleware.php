<?php

namespace App\Http\Middleware;

use App\Enums\EntityCode;
use App\Models\User;
use App\Services\EntityContextService;
use Closure;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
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

        $activeEntity = $entityContext->activeEntity();
        $code = EntityCode::tryFrom((string) ($activeEntity?->code ?? ''));

        FilamentColor::register([
            'primary' => $code ? $code->filamentPrimary() : Color::Zinc,
            'gray' => Color::Zinc,
            'success' => Color::Emerald,
            'warning' => Color::Amber,
            'danger' => Color::Rose,
            // Info stays semantic blue; never borrow a company brand color.
            'info' => Color::Sky,
        ]);

        return $next($request);
    }
}
