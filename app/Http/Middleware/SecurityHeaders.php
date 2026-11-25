<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protections on every page: no framing by other sites (clickjacking), no MIME sniffing,
 * no full URLs leaked to other sites, and HTTPS remembered once the site is reached over it.
 *
 * The policy stops at frame-ancestors, base-uri and object-src on purpose: a script allowlist
 * would break the owner's Google Tag Manager tags and the embeds they paste into pages.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $ancestors = implode(' ', ["'self'", ...config('compro.frame_ancestors')]);

        $headers = [
            'Content-Security-Policy' => "frame-ancestors {$ancestors}; base-uri 'self'; object-src 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        // Not includeSubDomains: the owner's other subdomains may not have HTTPS.
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
