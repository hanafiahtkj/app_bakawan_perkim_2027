<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('bakawan.security.headers_enabled', true)) {
            return $response;
        }

        $response->headers->set('X-Frame-Options', 'DENY', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self), payment=()', false);
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none', false);

        if ((app()->environment('production') || config('bakawan.security.hsts_enabled', false)) && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains', false);
        }

        if (config('bakawan.security.csp_enabled', true) && ! $request->is('api/*') && ! $response->headers->has('Content-Security-Policy')) {
            $isLocal = app()->environment('local');

            $scriptSrc = "'self' 'unsafe-inline' https://www.gstatic.com".($isLocal ? " 'unsafe-eval' http://localhost:* http://127.0.0.1:*" : '');
            $styleSrc = "'self' 'unsafe-inline' https://fonts.googleapis.com".($isLocal ? ' http://localhost:* http://127.0.0.1:*' : '');
            $connectSrc = "'self' ws: wss: https://*.tile.openstreetmap.org https://server.arcgisonline.com https://fcm.googleapis.com https://fcmregistrations.googleapis.com https://firebaseinstallations.googleapis.com https://www.gstatic.com".($isLocal ? ' http://localhost:* http://127.0.0.1:*' : '');

            $directives = [
                "default-src 'self'",
                "script-src {$scriptSrc}",
                "style-src {$styleSrc}",
                "font-src 'self' data: https://fonts.gstatic.com",
                "img-src 'self' data: blob: https://*.tile.openstreetmap.org https://*.basemaps.cartocdn.com https://server.arcgisonline.com https://i.ytimg.com https://bakawan.banjarmasinkota.go.id",
                "frame-src 'self' https://www.youtube-nocookie.com https://www.youtube.com https://my.pkp.go.id",
                "connect-src {$connectSrc}",
                "worker-src 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "frame-ancestors 'none'",
                "form-action 'self'",
            ];

            $response->headers->set('Content-Security-Policy', implode('; ', $directives));
        }

        return $response;
    }
}
