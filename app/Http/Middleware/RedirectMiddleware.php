<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->secure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        $path = '/'.ltrim($request->getPathInfo(), '/');
        $query = $request->getQueryString();
        $suffix = $query ? '?'.$query : '';
        $base = $request->getBaseUrl();

        if (str_contains($request->getRequestUri(), '//')) {
            $cleanPath = preg_replace('#/+#', '/', $path) ?: '/';
            if ($cleanPath !== '/' && str_ends_with($cleanPath, '/')) {
                $cleanPath = rtrim($cleanPath, '/');
            }

            return redirect($base.$cleanPath.$suffix, 301);
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            return redirect($base.rtrim($path, '/').$suffix, 301);
        }

        if (str_starts_with($path, '/index.php')) {
            $stripped = substr($path, strlen('/index.php')) ?: '/';

            return redirect($base.$stripped.$suffix, 301);
        }

        $redirects = config('redirects', []);
        if (isset($redirects[$path])) {
            return redirect($base.$redirects[$path].$suffix, 301);
        }

        return $next($request);
    }
}
