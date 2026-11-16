<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Performance monitoring: writes a warning to the daily log when a request
 * takes longer than LOG_SLOW_REQUESTS_MS (default 2000 ms), with the route and
 * the number of database queries, so slow pages can be found in production.
 */
class LogSlowRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $limit = (int) config('app.slow_request_ms', 2000);

        $queries = 0;
        \Illuminate\Support\Facades\DB::listen(function () use (&$queries) { $queries++; });
        $start = microtime(true);

        $response = $next($request);

        $ms = (int) round((microtime(true) - $start) * 1000);

        // Local/testing only: let the browser tests read the query count per page.
        if (config('app.debug') && !app()->environment('production')) {
            $response->headers->set('X-Query-Count', (string) $queries);
            $response->headers->set('X-Response-Time-Ms', (string) $ms);
        }
        if ($limit > 0 && $ms >= $limit) {
            Log::channel('daily')->warning("Slow request: {$request->method()} {$request->path()} took {$ms} ms ({$queries} queries)", [
                'route' => $request->route()?->getName(),
                'user'  => $request->user()?->id,
            ]);
        }

        return $response;
    }
}
