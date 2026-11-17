<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers on every page.
 *
 * The content security policy allows this site plus the two CDNs the PDF
 * viewer uses (cdnjs for PDF.js, jsDelivr for its fonts). 'unsafe-inline' is
 * still needed because many pages use inline onclick handlers; the policy
 * still blocks plugins, foreign framing, foreign forms and other hosts.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options'        => 'SAMEORIGIN',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com",
                "worker-src 'self' blob: https://cdnjs.cloudflare.com",
                "style-src 'self' 'unsafe-inline'",
                "img-src 'self' data: blob:",
                "font-src 'self' data:",
                "connect-src 'self' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net",
                "frame-src 'self' blob:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
            ]),
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (!$response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Signed-in pages hold personal data: never store them in the browser
        // or a shared cache (Back button after logout shows nothing private).
        if ($request->user() || $request->is('two-factor-challenge')) {
            $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        // Don't advertise the PHP version.
        $response->headers->remove('X-Powered-By');
        if (function_exists('header_remove') && !headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
