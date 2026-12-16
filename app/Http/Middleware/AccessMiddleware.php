<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AccessMiddleware
{
    public function handle(Request $request, Closure $next, string $slug): Response
    {
        $user = $request->user();
        if (! $user || ! $user->is_active) {
            return redirect()->route('login');
        }

        if (! $user->hasRouteAccess($slug)) {
            abort(403, 'You do not have permission to access this module.');
        }

        return $next($request);
    }
}
