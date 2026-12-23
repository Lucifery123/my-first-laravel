<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Stop other sites from showing this app inside a frame (clickjacking).
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set(
            'Content-Security-Policy',
            "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'",
        );

        // Stop browsers from guessing a file's type.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Do not send full URLs, such as password reset links, to other sites.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Turn off browser features this app does not use.
        $response->headers->set('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');

        // Browsers remember this, so send it only from the real HTTPS site.
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
