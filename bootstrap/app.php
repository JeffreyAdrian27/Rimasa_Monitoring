<?php

use App\Http\Middleware\CheckPagePermission;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ValidateActiveSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'session.active' => ValidateActiveSession::class,
            'permission' => CheckPagePermission::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            $intended = $request->getRequestUri();
            if (is_string($intended) && str_starts_with($intended, '/') && ! str_starts_with($intended, '//') && $intended !== '/login') {
                return route('login', ['redirect' => $intended]);
            }

            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
