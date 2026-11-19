<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production every plain-HTTP request is sent to the HTTPS address of
 * APP_URL (301). The target host comes from APP_URL, never from the request,
 * so a forged Host header cannot redirect people elsewhere. Behind a proxy or
 * load balancer the X-Forwarded-Proto header decides (trusted in bootstrap/app.php).
 * The /up health check is left alone so the host's internal checks keep working.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && config('app.force_https') && !$request->secure() && !$request->is('up')) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: $request->getHost();

            return redirect()->away('https://' . $host . $request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
