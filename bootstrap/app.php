<?php

declare(strict_types=1);

use App\Http\Middleware\AccessMiddleware;
use App\Http\Middleware\RedirectMiddleware;
use App\Http\Middleware\RobotsMiddleware;
use App\Models\NotFoundLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [
            'demobooking_appearance',
        ]);

        $middleware->web(append: [
            RedirectMiddleware::class,
            RobotsMiddleware::class,
        ]);

        $middleware->alias([
            'access' => AccessMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->expectsJson() && Schema::hasTable('not_found_logs')) {
                $path = '/'.ltrim($request->path(), '/');
                $junk = ['.php', 'wp-', 'xmlrpc', '.env', '.git', 'phpmyadmin', 'adminer', 'cgi-bin'];
                $isJunk = false;
                foreach ($junk as $needle) {
                    if (stripos($path, $needle) !== false) {
                        $isJunk = true;
                        break;
                    }
                }
                if (! $isJunk && strlen($path) <= 450) {
                    $existing = NotFoundLog::query()->where('path', $path)->first();
                    if ($existing) {
                        $existing->increment('hits');
                        $existing->update(['last_seen_at' => now()]);
                    } elseif (NotFoundLog::query()->count() < 500) {
                        NotFoundLog::query()->create([
                            'path' => $path,
                            'hits' => 1,
                            'last_seen_at' => now(),
                        ]);
                    }
                }
            }

            return null;
        });
    })->create();
