<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! Str::startsWith((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $isDebugPage = config('app.debug') && $response->getStatusCode() === 500;

        if (! Vite::isRunningHot() && ! $isDebugPage) {
            $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy($request));
        }

        /* En un equipo compartido, el botón Atrás no debe mostrar datos después de salir. */
        if ($request->hasSession() && $request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    /**
     * El sitio no usa código incrustado, salvo el de Laravel Boost en desarrollo. El panel sí lo necesita, porque Livewire y Alpine evalúan
     * expresiones. Los formularios pueden terminar en Wompi, que recibe la redirección del pago.
     */
    private function contentSecurityPolicy(Request $request): string
    {
        $scripts = match (true) {
            $request->is('admin', 'admin/*') => "'self' 'unsafe-inline' 'unsafe-eval'",
            $this->boostLogsBrowserErrors() => "'self' 'unsafe-inline'",
            default => "'self'",
        };
        $checkout = parse_url((string) config('services.wompi.checkout_url'), PHP_URL_HOST);

        return implode('; ', [
            "default-src 'self'",
            "script-src {$scripts}",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
            'frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://drive.google.com',
            "form-action 'self'".($checkout ? " https://{$checkout}" : ''),
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }

    /** En desarrollo, Laravel Boost incrusta un script que registra los errores del navegador. */
    private function boostLogsBrowserErrors(): bool
    {
        return app()->isLocal() && config('boost.enabled', true) && config('boost.browser_logs_watcher', true);
    }
}
