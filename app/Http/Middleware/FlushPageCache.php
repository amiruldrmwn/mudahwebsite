<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Any change made in the admin or by Flaz Cloud starts a new version of the cached pages.
 */
class FlushPageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $request->is('admin/*', '_flaz/*') && $response->getStatusCode() < 400) {
            PageCache::flush();
        }

        return $response;
    }
}
