<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pide la autorización de datos a quien fue inscrito por un tercero
 * o cuando cambia la versión de la política.
 */
class EnsurePolicyAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->hasAcceptedCurrentPolicy()) {
            return redirect()->guest(route('consent.show'));
        }

        return $next($request);
    }
}
