<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        // A nonce per request: only inline scripts carrying the nonce run
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        $scriptSrc = "'self' 'nonce-{$nonce}'";
        // v27: there is no inline style in the templates; doctor colours became classes inside a <style nonce>
        $styleSrc = "'self' 'nonce-{$nonce}'";
        $connect = "'self'";
        // Development mode (the vite dev server) only
        if (app()->environment('local') && file_exists(public_path('hot'))) {
            $hot = rtrim(trim(file_get_contents(public_path('hot'))), '/');
            $scriptSrc .= " {$hot}";
            $styleSrc .= " {$hot}";
            $connect .= " {$hot} ws://".parse_url($hot, PHP_URL_HOST).':'.parse_url($hot, PHP_URL_PORT);
        }
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src {$scriptSrc}",
            "style-src {$styleSrc}",
            "img-src 'self' data:",
            "font-src 'self' data:",
            "connect-src {$connect}",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]));

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        // Account, admin and booking pages are never cached
        if (! $request->is('media/*') && (Auth::guard('web')->check() || Auth::guard('staff')->check() || $request->is('admin*', 'account*', 'login', 'register', 'booking/*', 'book*'))) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
