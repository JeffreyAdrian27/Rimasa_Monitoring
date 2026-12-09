<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Anti-Fingerprinting
        $response->headers->remove('X-Powered-By');
        $response->headers->remove('Server');

        // Anti-Dorking (block search engines & archival)
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');

        // Defense-in-depth HTTP security headers (allow SAMEORIGIN only for authenticated inline file previews)
        $isInlinePreview = $request->is('files/*/*/preview');
        $response->headers->set('X-Frame-Options', $isInlinePreview ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Anti Back-Button Cache Leak for authenticated pages and API responses
        if ($request->user() || $request->is('api/*') || $request->is('files/*')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        return $response;
    }
}
