<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Illuminate\Http\Request;

/** La doble verificación es obligatoria para administradores y opcional para docentes. */
class RequireAdminMultiFactor extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        return $request->user()?->isAdmin() ? parent::handle($request, $next) : $next($request);
    }
}
